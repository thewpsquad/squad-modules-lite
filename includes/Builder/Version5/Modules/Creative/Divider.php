<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Divider Module (Divi 5 / Block API).
 *
 * @since   3.4.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Version5\Modules\Creative;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

if ( ! class_exists( 'ET\Builder\Packages\Module\Module' ) ) {
	return;
}

use DiviSquad\Builder\Version5\Abstracts\Module;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module as DiviModule;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use Throwable;
use WP_Block;
use function esc_attr;
use function esc_url;
use function wp_enqueue_script;
use function wp_json_encode;
use function wp_kses_post;

/**
 * Divider Module class.
 *
 * @since 3.4.0
 */
class Divider extends Module {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/divider/';
	}

	/**
	 * Add the module classnames.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $args Classnames arguments.
	 *
	 * @return void
	 */
	public static function module_classnames( array $args ): void {
		$args['classnamesInstance']->add( 'disq_divider' );
		$args['classnamesInstance']->add(
			ElementClassnames::classnames(
				array(
					'attrs' => $args['attrs']['module']['decoration'] ?? array(),
				)
			)
		);
	}

	/**
	 * Assign the module's frontend script data.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $args Script data arguments.
	 *
	 * @return void
	 */
	public static function module_script_data( array $args ): void {
		$args['elements']->script_data(
			array(
				'attrName' => 'module',
			)
		);
	}

	/**
	 * Register the module style declarations.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $args Style arguments provided by Divi.
	 *
	 * @return void
	 */
	public static function module_styles( array $args ): void {
		$attrs    = $args['attrs'] ?? array();
		$elements = $args['elements'];
		$settings = $args['settings'] ?? array();

		Style::add(
			array(
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => array(
					$elements->style(
						array(
							'attrName'   => 'module',
							'styleProps' => array(
								'disabledOn'     => array(
									'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
								),
								'advancedStyles' => self::squad_divider_advanced_styles( $args, $attrs ),
							),
						)
					),
					$elements->style( array( 'attrName' => 'dividerWrapper' ) ),
					$elements->style( array( 'attrName' => 'dividerElement' ) ),
					$elements->style( array( 'attrName' => 'dividerIconElement' ) ),
					$elements->style(
						array(
							'attrName'   => 'dividerTextElement',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .divider-elements .divider-icon-text",
											'attr'                => $attrs['dividerTextElement']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_text_clip_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					CssStyle::style(
						array(
							'selector' => $args['orderClass'],
							'attr'     => $attrs['css'] ?? array(),
						)
					),
				),
			)
		);
	}

	/**
	 * The CSS rules behind the divider's own design settings.
	 *
	 * Divi's decoration groups cover the module box; everything the divider draws inside it
	 * — the rules themselves, the element that breaks them, the icon and the Lottie player —
	 * is this module's own markup, so each declaration is built here. None of it was being
	 * emitted before: even Line Color and Divider Weight, which the module has always
	 * offered, reached the page as nothing at all.
	 *
	 * Every user value passes through {@see self::sanitize_css_length()} or
	 * {@see self::sanitize_css_background()} first, because these land inside a declaration
	 * verbatim.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $args  Style arguments, for the order class.
	 * @param array<string, mixed> $attrs Block attributes.
	 *
	 * @return array<int, array<string, mixed>> Advanced style definitions.
	 */
	protected static function squad_divider_advanced_styles( array $args, array $attrs ): array {
		$order_class = (string) ( $args['orderClass'] ?? '' );
		$attr        = $attrs['content']['innerContent'] ?? array();

		$elements_selector = "{$order_class} .divider-elements";
		$line_selector     = "{$elements_selector} .divider-item.divider-element hr";
		$left_selector     = "{$elements_selector} .divider-item.divider-element.left";
		$right_selector    = "{$elements_selector} .divider-item.divider-element.right";
		$icon_selector     = "{$elements_selector} .divider-icon-wrapper .icon-element";
		$glyph_selector    = "{$icon_selector} .et-pb-icon.divider-icon";
		$image_selector    = "{$icon_selector} img.divider-image";
		$lottie_selector   = "{$icon_selector} .squad-lottie-player";

		/**
		 * Build one `divi/common` entry from a declaration builder.
		 *
		 * @param string   $selector    CSS selector the declaration applies to.
		 * @param callable $declaration Receives the resolved attribute value, returns CSS.
		 *
		 * @return array<string, mixed>
		 */
		$rule = static function ( string $selector, callable $declaration ) use ( $attr ): array {
			return array(
				'componentName' => 'divi/common',
				'props'         => array(
					'selector'            => $selector,
					'attr'                => $attr,
					'declarationFunction' => static function ( $params ) use ( $declaration ) {
						return $declaration( (array) ( $params['attrValue'] ?? array() ) );
					},
				),
			);
		};

		return array(
			// The dividing lines themselves.
			$rule(
				$line_selector,
				static function ( array $value ): string {
					$declarations = '';

					// A custom per-side colour is drawn as a background further down, so the
					// shared border colour would fight with it.
					if ( 'on' !== (string) ( $value['useCustomColor'] ?? 'off' ) ) {
						$color = self::sanitize_css_background( (string) ( $value['dividerColor'] ?? '' ) );
						if ( '' !== $color ) {
							$declarations .= 'border-top-color: ' . $color . ';';
						}
					}

					$allowed_styles = array( 'solid', 'dotted', 'dashed', 'double', 'groove', 'ridge', 'inset', 'outset' );
					$style          = (string) ( $value['dividerStyle'] ?? '' );
					if ( in_array( $style, $allowed_styles, true ) ) {
						$declarations .= 'border-top-style: ' . $style . ';';
					}

					$weight = self::sanitize_css_length( (string) ( $value['dividerWeight'] ?? '' ) );
					if ( '' !== $weight ) {
						$declarations .= 'border-top-width: ' . $weight . ';height: ' . $weight . ';';
					}

					$radius = self::sanitize_css_length( (string) ( $value['dividerBorderRadius'] ?? '' ) );
					if ( '' !== $radius ) {
						$declarations .= 'border-radius: ' . $radius . ';';
					}

					return $declarations;
				}
			),

			// Per-side colours, which Divi 4 paints as a background rather than a border so
			// the two halves can differ.
			$rule(
				"{$left_selector} hr",
				static function ( array $value ): string {
					if ( 'on' !== (string) ( $value['useCustomColor'] ?? 'off' ) ) {
						return '';
					}

					$color = self::sanitize_css_background( (string) ( $value['dividerLeftColor'] ?? '' ) );

					return '' !== $color ? 'background-color: ' . $color . ';' : '';
				}
			),
			$rule(
				"{$right_selector} hr",
				static function ( array $value ): string {
					if ( 'on' !== (string) ( $value['useCustomColor'] ?? 'off' ) ) {
						return '';
					}

					$color = self::sanitize_css_background( (string) ( $value['dividerRightColor'] ?? '' ) );

					return '' !== $color ? 'background-color: ' . $color . ';' : '';
				}
			),

			// Per-side widths.
			$rule(
				$left_selector,
				static function ( array $value ): string {
					if ( 'on' !== (string) ( $value['dividerCustomSize'] ?? 'off' ) ) {
						return '';
					}

					$width = self::sanitize_css_length( (string) ( $value['dividerCustomSizeLeft'] ?? '' ) );

					return '' !== $width ? 'width: ' . $width . ';' : '';
				}
			),
			$rule(
				$right_selector,
				static function ( array $value ): string {
					if ( 'on' !== (string) ( $value['dividerCustomSize'] ?? 'off' ) ) {
						return '';
					}

					$width = self::sanitize_css_length( (string) ( $value['dividerCustomSizeRight'] ?? '' ) );

					return '' !== $width ? 'width: ' . $width . ';' : '';
				}
			),

			// The row that holds the lines and the element.
			$rule(
				$elements_selector,
				static function ( array $value ): string {
					$declarations = '';

					$max_width = self::sanitize_css_length( (string) ( $value['dividerMaxWidth'] ?? '' ) );
					if ( '' !== $max_width ) {
						$declarations .= 'max-width: ' . $max_width . ';';
					}

					$gap = self::sanitize_css_length( (string) ( $value['elementGap'] ?? '' ) );
					if ( '' !== $gap ) {
						$declarations .= 'gap: ' . $gap . ';';
					}

					return $declarations;
				}
			),

			// Stacked lines sit in a column, so their spacing is the side wrapper's gap.
			$rule(
				"{$elements_selector} .divider-item.divider-element",
				static function ( array $value ): string {
					if ( 'on' !== (string) ( $value['multipleDivider'] ?? 'off' ) ) {
						return '';
					}

					$gap = self::sanitize_css_length( (string) ( $value['multipleDividerGap'] ?? '' ) );

					return '' !== $gap ? 'gap: ' . $gap . ';' : '';
				}
			),

			// The element that breaks the line.
			$rule(
				$icon_selector,
				static function ( array $value ): string {
					$background = self::sanitize_css_background( (string) ( $value['iconBackgroundColor'] ?? '' ) );

					return '' !== $background ? 'background-color: ' . $background . ';' : '';
				}
			),
			$rule(
				$glyph_selector,
				static function ( array $value ): string {
					$declarations = '';

					$color = self::sanitize_css_background( (string) ( $value['iconColor'] ?? '' ) );
					if ( '' !== $color ) {
						$declarations .= 'color: ' . $color . ';';
					}

					$size = self::sanitize_css_length( (string) ( $value['iconSize'] ?? '' ) );
					if ( '' !== $size ) {
						$declarations .= 'font-size: ' . $size . ';';
					}

					return $declarations;
				}
			),
			$rule(
				$image_selector,
				static function ( array $value ): string {
					return self::squad_size_declarations(
						(string) ( $value['imageWidth'] ?? '' ),
						(string) ( $value['imageHeight'] ?? '' )
					);
				}
			),
			$rule(
				$lottie_selector,
				static function ( array $value ): string {
					$declarations = self::squad_size_declarations(
						(string) ( $value['lottieWidth'] ?? '' ),
						(string) ( $value['lottieHeight'] ?? '' )
					);

					$background = self::sanitize_css_background( (string) ( $value['lottieBackgroundColor'] ?? '' ) );
					if ( '' !== $background ) {
						$declarations .= 'background-color: ' . $background . ';';
					}

					/*
					 * The player draws an inline SVG, so there is no single element to colour.
					 * Divi 4 recolours it by pushing the value onto every stroke and fill the
					 * animation paints, which is what these two declarations do here.
					 */
					$color = self::sanitize_css_background( (string) ( $value['lottieColor'] ?? '' ) );
					if ( '' !== $color ) {
						$declarations .= 'color: ' . $color . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$lottie_selector} svg path",
				static function ( array $value ): string {
					$color = self::sanitize_css_background( (string) ( $value['lottieColor'] ?? '' ) );

					return '' !== $color ? 'fill: ' . $color . ';stroke: ' . $color . ';' : '';
				}
			),
		);
	}

	/**
	 * Width and height declarations for a sized element, each dropped when unusable.
	 *
	 * @since 5.0.0
	 *
	 * @param string $width  Raw width value.
	 * @param string $height Raw height value.
	 *
	 * @return string CSS declarations, possibly empty.
	 */
	protected static function squad_size_declarations( string $width, string $height ): string {
		$declarations = '';

		$safe_width = self::sanitize_css_length( $width );
		if ( '' !== $safe_width ) {
			$declarations .= 'width: ' . $safe_width . ';';
		}

		$safe_height = self::sanitize_css_length( $height );
		if ( '' !== $safe_height ) {
			$declarations .= 'height: ' . $safe_height . ';';
		}

		return $declarations;
	}

	/**
	 * Filling and outlining the divider's text.
	 *
	 * The classic builder calls this text clip and offers it here as it does on Typing Text:
	 * the inside of the letters takes a fill colour, the edge takes a stroke, and the module's
	 * background can be shown through them. Three `-webkit-` properties, none of which Divi has
	 * a decoration for.
	 *
	 * Written `!important`, as the classic builder writes them: Divi emits its own `color` for
	 * this element from the typography group and on the same selector, so without it the fill
	 * loses and the setting appears to do nothing.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed $value The element's stored content attributes.
	 *
	 * @return string The declarations, or an empty string.
	 */
	protected static function squad_text_clip_declarations( $value ): string {
		$clip = (array) $value;

		if ( 'on' !== ( $clip['clipEnable'] ?? '' ) ) {
			return '';
		}

		$declarations = '';
		$fill         = self::squad_clip_colour( (string) ( $clip['fillColor'] ?? '' ) );

		if ( '' !== $fill ) {
			$declarations .= "-webkit-text-fill-color:{$fill} !important;";
		}

		$stroke = self::squad_clip_colour( (string) ( $clip['strokeColor'] ?? '' ) );

		if ( '' !== $stroke ) {
			$declarations .= "-webkit-text-stroke-color:{$stroke} !important;";
		}

		$raw   = trim( (string) ( $clip['strokeWidth'] ?? '' ) );
		$width = 1 === preg_match( '/^\d+(\.\d+)?$/', $raw ) ? "{$raw}px" : self::sanitize_css_length( $raw );

		if ( '' !== $width ) {
			$declarations .= "-webkit-text-stroke-width:{$width} !important;";
		}

		if ( 'on' === ( $clip['bgClipEnable'] ?? '' ) ) {
			$declarations .= '-webkit-background-clip:text;background-clip:text;';
		}

		return $declarations;
	}

	/**
	 * A colour, or an empty string.
	 *
	 * Checked for one of the shapes a colour field legitimately produces rather than scrubbed of
	 * the characters that would break out of a declaration.
	 *
	 * @since 5.0.0
	 *
	 * @param string $value The stored value.
	 *
	 * @return string
	 */
	protected static function squad_clip_colour( string $value ): string {
		$raw = trim( $value );

		if ( '' === $raw || 1 === preg_match( '/[;{}:]/', $raw ) ) {
			return '';
		}

		foreach ( array( '/^#[0-9a-fA-F]{3,8}$/', '/^(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]+\)$/i', '/^[a-zA-Z]+$/' ) as $shape ) {
			if ( 1 === preg_match( $shape, $raw ) ) {
				return $raw;
			}
		}

		return '';
	}

	/**
	 * Render callback for the Divider module.
	 *
	 * Mirrors the Divi 4 markup so the existing frontend CSS/JS applies:
	 * `.divider-elements > .divider-item.divider-element.left + .divider-icon-wrapper + .divider-item.divider-element.right`.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $attrs    Block attributes.
	 * @param string               $content  Inner content.
	 * @param WP_Block             $block    Parsed block instance.
	 * @param ModuleElements       $elements ModuleElements instance.
	 *
	 * @return string Rendered HTML.
	 */
	public static function render_callback( array $attrs, string $content, WP_Block $block, $elements ): string {
		try {
			$inner = $attrs['content']['innerContent']['desktop']['value'] ?? array();

			$divider_type      = $inner['dividerType'] ?? 'icon';
			$divider_icon_type = $inner['dividerIconType'] ?? 'icon';
			$divider_position  = $inner['dividerPosition'] ?? 'center';

			// JS-driven only when the icon type is lottie.
			if ( 'lottie' === $divider_icon_type ) {
				// Load the lottie library for lottie image in the frontend.
				wp_enqueue_script( 'squad-module-lottie' );
				// Load the module scripts for frontend rendering.
				wp_enqueue_script( 'squad-module-divider' );
			}

			$html = self::squad_render_divider( $inner, $divider_type, $divider_icon_type, $divider_position );

			return DiviModule::render(
				array(
					'orderIndex'          => $block->parsed_block['orderIndex'],
					'storeInstance'       => $block->parsed_block['storeInstance'],
					'attrs'               => $attrs,
					'elements'            => $elements,
					'id'                  => $block->parsed_block['id'],
					'name'                => $block->block_type->name,
					'moduleCategory'      => $block->block_type->category,
					'classnamesFunction'  => array( self::class, 'module_classnames' ),
					'stylesComponent'     => array( self::class, 'module_styles' ),
					'scriptDataComponent' => array( self::class, 'module_script_data' ),
					'children'            => $elements->style_components( array( 'attrName' => 'module' ) ) . $html,
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Divider module' );

			return '';
		}
	}

	/**
	 * Render the divider wrapper markup.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $inner             Inner content values.
	 * @param string               $divider_type      Divider type (none|text|icon).
	 * @param string               $divider_icon_type Icon type (none|icon|image|lottie).
	 * @param string               $divider_position  Line position class.
	 *
	 * @return string
	 */
	protected static function squad_render_divider( array $inner, string $divider_type, string $divider_icon_type, string $divider_position ): string {
		/*
		 * The stylesheet reads the placement class to decide which side of the line to hide
		 * (`.left` hides the left line so the element sits at the start, `.right` the
		 * mirror). Divi 4 takes that class from `divider_element_placement`, which is a
		 * separate setting from the line's vertical position — reusing the latter here made
		 * "Top" and "Bottom" silently move the element sideways instead.
		 */
		$allowed_placements = array( 'left', 'center', 'right' );
		$placement          = (string) ( $inner['elementPlacement'] ?? 'center' );
		$placement          = in_array( $placement, $allowed_placements, true ) ? $placement : 'center';

		// Divi 4 puts the line style on the wrapper as well as in the CSS, and the
		// stylesheet's `:not(.customize)` rules key off it.
		$allowed_styles = array( 'solid', 'dotted', 'dashed', 'double', 'groove', 'ridge', 'inset', 'outset' );
		$divider_style  = (string) ( $inner['dividerStyle'] ?? 'solid' );
		$divider_style  = in_array( $divider_style, $allowed_styles, true ) ? $divider_style : 'solid';

		$wrapper_classes = array(
			'divider-elements',
			'et_pb_with_background',
			$placement,
			$divider_type,
			$divider_style,
		);

		if ( 'on' === (string) ( $inner['useCustomColor'] ?? 'off' ) ) {
			$wrapper_classes[] = 'customize';
		}

		$wrapper_classes = array_map( 'sanitize_html_class', $wrapper_classes );

		$divider_left  = array( 'divider-item', 'divider-element', 'left' );
		$divider_right = array( 'divider-item', 'divider-element', 'right' );

		$icon = 'none' !== $divider_type
			? self::squad_render_divider_icon( $inner, $divider_type, $divider_icon_type )
			: '';

		// Each side draws the same number of rules; the gap between them is a CSS gap on
		// the side wrapper, which is why the lines stack rather than overlap.
		$line_count = 'on' === (string) ( $inner['multipleDivider'] ?? 'off' )
			? max( 1, min( 10, absint( $inner['multipleDividerNo'] ?? 2 ) ) )
			: 1;
		$lines      = str_repeat( '<hr/>', $line_count );

		$content = sprintf(
			'<span class="%1$s">%4$s</span>%3$s<span class="%2$s">%4$s</span>',
			esc_attr( implode( ' ', $divider_left ) ),
			esc_attr( implode( ' ', $divider_right ) ),
			$icon,
			$lines
		);

		return sprintf(
			'<div class="%2$s">%1$s</div>',
			$content,
			esc_attr( implode( ' ', $wrapper_classes ) )
		);
	}

	/**
	 * Render the divider icon wrapper.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $inner             Inner content values.
	 * @param string               $divider_type      Divider type (none|text|icon).
	 * @param string               $divider_icon_type Icon type (none|icon|image|lottie).
	 *
	 * @return string
	 */
	protected static function squad_render_divider_icon( array $inner, string $divider_type, string $divider_icon_type ): string {
		$element = '';

		if ( 'text' === $divider_type ) {
			$text = $inner['dividerIconText'] ?? '';

			$allowed_tags = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'div' );
			$text_tag     = (string) ( $inner['dividerIconTextTag'] ?? 'h2' );
			$text_tag     = in_array( $text_tag, $allowed_tags, true ) ? $text_tag : 'h2';

			$element = sprintf( '<%1$s class="divider-icon-text">%2$s</%1$s>', $text_tag, wp_kses_post( $text ) );
		} elseif ( 'icon' === $divider_type ) {
			switch ( $divider_icon_type ) {
				case 'icon':
					$icon_char = self::resolve_icon( $inner['dividerIcon'] ?? array() );
					if ( '' !== $icon_char ) {
						$element = sprintf(
							'<span class="et-pb-icon divider-icon">%s</span>',
							esc_html( $icon_char )
						);
					}
					break;

				case 'image':
					$image = self::resolve_upload_url( $inner['dividerImage'] ?? '' );
					$alt   = $inner['dividerImageAlt'] ?? '';

					if ( '' !== $image ) {
						$element = sprintf(
							'<img class="divider-image et_pb_image_wrap" src="%1$s" alt="%2$s" />',
							esc_url( $image ),
							esc_attr( $alt )
						);
					}
					break;

				case 'lottie':
					$element = self::squad_render_divider_icon_lottie( $inner );
					break;
			}
		}

		return sprintf(
			'<span class="divider-icon-wrapper"><span class="icon-element">%1$s</span></span>',
			$element
		);
	}

	/**
	 * Render the divider lottie player markup.
	 *
	 * Outputs the same data-attributes the Divi 4 frontend script reads.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $inner Inner content values.
	 *
	 * @return string
	 */
	protected static function squad_render_divider_icon_lottie( array $inner ): string {
		$lottie_type = $inner['lottieSrcType'] ?? 'remote';

		/*
		 * An uploaded file is stored as `array( 'src' => …, 'id' => …, … )` under Divi 5, so
		 * it has to be resolved rather than used directly — casting the array would put the
		 * literal `Array` in the `data-src` and the player would fetch nothing.
		 */
		$lottie_src = 'local' === $lottie_type
			? self::resolve_upload_url( $inner['lottieSrcUpload'] ?? '' )
			: (string) ( $inner['lottieSrcRemote'] ?? '' );

		/*
		 * The frontend player reads its settings out of `moduleReference` under the Divi 4
		 * field names, which is why the keys are snake_case here while the attributes that
		 * feed them are not. These were hard-coded to their defaults, so every playback
		 * setting the classic builder offers did nothing on a Divi 5 page.
		 */
		$module_references = array(
			'lottie_trigger_method'  => (string) ( $inner['lottieTriggerMethod'] ?? 'freeze-click' ),
			'lottie_mouseout_action' => (string) ( $inner['lottieMouseoutAction'] ?? 'no_action' ),
			'lottie_click_action'    => (string) ( $inner['lottieClickAction'] ?? 'no_action' ),
			'lottie_scroll'          => (string) ( $inner['lottieScroll'] ?? 'row' ),
			'lottie_play_on_hover'   => (string) ( $inner['lottiePlayOnHover'] ?? 'off' ),
			'lottie_loop'            => (string) ( $inner['lottieLoop'] ?? 'off' ),
			'lottie_loop_no_times'   => (string) ( $inner['lottieLoopNoTimes'] ?? '0' ),
			'lottie_delay'           => (string) ( $inner['lottieDelay'] ?? '0' ),
			'lottie_speed'           => (string) ( $inner['lottieSpeed'] ?? '1' ),
			'lottie_mode'            => (string) ( $inner['lottieMode'] ?? 'normal' ),
			'lottie_direction'       => (string) ( $inner['lottieDirection'] ?? '1' ),
			'lottie_renderer'        => (string) ( $inner['lottieRenderer'] ?? 'svg' ),
		);

		$options = wp_json_encode(
			array(
				'fieldPrefix'     => '',
				'moduleReference' => $module_references,
			)
		);

		return sprintf(
			'<span class="squad-lottie-player lottie-player-container" data-src="%1$s" data-options=\'%2$s\'></span>',
			esc_url( $lottie_src ),
			esc_attr( (string) $options )
		);
	}
}
