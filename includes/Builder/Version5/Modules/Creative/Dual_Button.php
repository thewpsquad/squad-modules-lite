<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Dual Button Module (Divi 5 / Block API).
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
use function wp_kses_post;

/**
 * Dual Button Module class.
 *
 * @since 3.4.0
 */
class Dual_Button extends Module {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/dual-button/';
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
		$args['classnamesInstance']->add( 'disq_dual_button' );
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
								'advancedStyles' => self::squad_layout_styles( $args, $attrs ),
							),
						)
					),
					$elements->style( array( 'attrName' => 'buttonsWrapper' ) ),
					$elements->style( array( 'attrName' => 'separatorElement' ) ),
					$elements->style( array( 'attrName' => 'separatorIconElement' ) ),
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
	 * A button's icon, or an image in its place.
	 *
	 * The classic builder lets each button show either, chosen by its icon type. Divi 5 rendered
	 * only the icon, so the image and its dimensions had nothing to apply to — while the
	 * separator between the two buttons has supported both since it shipped.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $inner   The module's content values.
	 * @param string               $camel   `leftButton` or `rightButton`.
	 * @param string               $element `left_button` or `right_button`, the rendered class.
	 *
	 * @return string The markup, or an empty string when neither is set.
	 */
	private static function render_button_media( array $inner, string $camel, string $element ): string {
		$type = (string) ( $inner[ "{$camel}IconType" ] ?? 'icon' );

		// The classic builder can keep the icon out of sight until the button is hovered; this
		// class is what the reveal rules hang on.
		$wrapper = 'on' === ( $inner[ "{$camel}IconOnHover" ] ?? '' )
			? 'squad-icon-wrapper show-on-hover'
			: 'squad-icon-wrapper';

		if ( 'image' === $type ) {
			$raw = $inner[ "{$camel}Image" ] ?? '';
			$src = self::resolve_upload_url( $raw );

			if ( '' === $src ) {
				return '';
			}

			$alt = is_array( $raw ) ? ( $raw['alt'] ?? $raw['titleText'] ?? '' ) : '';

			return sprintf(
				'<span class="%4$s"><span class="icon-element"><img src="%1$s" alt="%2$s" class="squad-%3$s-image et_pb_image_wrap" /></span></span>',
				esc_url( $src ),
				esc_attr( $alt ),
				esc_attr( $element ),
				esc_attr( $wrapper )
			);
		}

		if ( 'none' === $type ) {
			return '';
		}

		$icon = $inner[ "{$camel}Icon" ] ?? '';
		$char = self::resolve_icon( is_array( $icon ) ? $icon : array() );

		return '' === $char
			? ''
			: sprintf(
				'<span class="%3$s"><span class="icon-element"><span class="et-pb-icon squad-%1$s-icon">%2$s</span></span></span>',
				esc_attr( $element ),
				esc_html( $char ),
				esc_attr( $wrapper )
			);
	}
	/**
	 * Render a single button element markup.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, string> $inner   The inner content values.
	 * @param string                $element The element key (left_button|right_button).
	 *
	 * @return string Rendered button HTML.
	 */
	private static function render_button( array $inner, string $element ): string {
		$camel  = 'left_button' === $element ? 'leftButton' : 'rightButton';
		$text   = $inner[ "{$camel}Text" ] ?? '';
		$url    = $inner[ "{$camel}Url" ] ?? '';
		$target = ( $inner[ "{$camel}UrlNewWindow" ] ?? 'off' ) === 'on' ? '_blank' : '_self';
		$icon   = $inner[ "{$camel}Icon" ] ?? '';

		if ( '' === $text ) {
			return '';
		}

		$icon_element = self::render_button_media( $inner, $camel, $element );

		return sprintf(
			'<a class="squad-button button-element %1$s et_pb_with_background" href="%2$s" target="%3$s"><span class="button-text">%4$s</span>%5$s</a>',
			esc_attr( $element ),
			esc_url( $url ),
			esc_attr( $target ),
			wp_kses_post( $text ),
			$icon_element
		);
	}

	/**
	 * Render the separator element markup.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, string> $inner The inner content values.
	 *
	 * @return string Rendered separator HTML.
	 */
	private static function render_separator( array $inner ): string {
		$is_icon = ( $inner['separatorIconEnable'] ?? 'off' ) === 'on';

		if ( $is_icon ) {
			// The separator can be drawn from an image instead of a glyph; the classic
			// builder switches between the two on this field.
			if ( 'image' === (string) ( $inner['separatorIconType'] ?? 'icon' ) ) {
				$image = self::resolve_upload_url( $inner['separatorImage'] ?? '' );
				if ( '' === $image ) {
					return '';
				}

				return sprintf(
					'<span class="squad-separator separator-element et_pb_with_background"><span class="squad-icon-wrapper"><span class="icon-element"><img class="squad-separator-image" src="%1$s" alt="%2$s" /></span></span></span>',
					esc_url( $image ),
					esc_attr( (string) ( $inner['separatorImageAlt'] ?? '' ) )
				);
			}

			$icon_char = self::resolve_icon( $inner['separatorIcon'] ?? array() );
			if ( '' === $icon_char ) {
				return '';
			}

			$inner_html = sprintf(
				'<span class="squad-icon-wrapper"><span class="icon-element"><span class="et-pb-icon squad-separator-icon">%1$s</span></span></span>',
				esc_html( $icon_char )
			);
		} else {
			$text = $inner['separatorText'] ?? '';
			if ( '' === $text ) {
				return '';
			}

			$inner_html = sprintf(
				'<span class="separator-text">%1$s</span>',
				wp_kses_post( $text )
			);
		}

		return sprintf(
			'<span class="squad-separator separator-element et_pb_with_background">%1$s</span>',
			$inner_html
		);
	}

	/**
	 * The wrapper and separator rules the classic builder exposes.
	 *
	 * Divi's decoration groups cover the module box and the three spacing groups cover the
	 * row, the separator and its icon; what is left is how the pair is aligned, how the row
	 * flows, and how the separator's icon or image is coloured and sized.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $args  Style arguments, for the order class.
	 * @param array<string, mixed> $attrs Block attributes.
	 *
	 * @return array<int, array<string, mixed>> Advanced style definitions.
	 */
	protected static function squad_layout_styles( array $args, array $attrs ): array {
		$order_class = (string) ( $args['orderClass'] ?? '' );
		$attr        = $attrs['content']['innerContent'] ?? array();
		$elements    = "{$order_class} .elements";
		$separator   = "{$elements} .squad-separator";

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

		$alignments = array( 'flex-start', 'center', 'flex-end' );

		return array(
			$rule(
				$order_class,
				static function ( array $value ) use ( $alignments ): string {
					$alignment = (string) ( $value['wrapperHorizontalAlignment'] ?? '' );

					return in_array( $alignment, $alignments, true ) ? 'justify-content: ' . $alignment . ';' : '';
				}
			),
			$rule(
				$elements,
				static function ( array $value ) use ( $alignments ): string {
					$declarations = '';

					$alignment = (string) ( $value['buttonsHorizontalAlignment'] ?? '' );
					if ( in_array( $alignment, $alignments, true ) ) {
						$declarations .= 'justify-content: ' . $alignment . ';';
					}

					$layout = (string) ( $value['wrapperElementsLayout'] ?? '' );
					if ( in_array( $layout, array( 'row', 'row-reverse', 'column', 'column-reverse' ), true ) ) {
						$declarations .= 'flex-direction: ' . $layout . ';';
					}

					$gap = self::sanitize_css_length( (string) ( $value['wrapperElementsGap'] ?? '' ) );
					if ( '' !== $gap ) {
						$declarations .= 'gap: ' . $gap . ';';
					}

					return $declarations;
				}
			),
			$rule(
				$separator,
				static function ( array $value ) use ( $alignments ): string {
					// Both of these only apply once the separator has been given a width of
					// its own; without that it sizes to its content and neither has an effect.
					if ( 'on' !== (string) ( $value['separatorCustomWidth'] ?? 'off' ) ) {
						return '';
					}

					$declarations = '';

					$width = self::sanitize_css_length( (string) ( $value['separatorWidth'] ?? '' ) );
					if ( '' !== $width ) {
						$declarations .= 'width: ' . $width . ';';
					}

					$alignment = (string) ( $value['separatorItemAlignment'] ?? '' );
					if ( in_array( $alignment, $alignments, true ) ) {
						$declarations .= 'justify-content: ' . $alignment . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$separator} .et-pb-icon.squad-separator-icon",
				static function ( array $value ): string {
					$declarations = '';

					$color = self::sanitize_css_background( (string) ( $value['separatorIconColor'] ?? '' ) );
					if ( '' !== $color ) {
						$declarations .= 'color: ' . $color . ';';
					}

					$size = self::sanitize_css_length( (string) ( $value['separatorIconSize'] ?? '' ) );
					if ( '' !== $size ) {
						$declarations .= 'font-size: ' . $size . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$separator} img.squad-separator-image",
				static function ( array $value ): string {
					$declarations = '';

					$width = self::sanitize_css_length( (string) ( $value['separatorImageWidth'] ?? '' ) );
					if ( '' !== $width ) {
						$declarations .= 'width: ' . $width . ';';
					}

					$height = self::sanitize_css_length( (string) ( $value['separatorImageHeight'] ?? '' ) );
					if ( '' !== $height ) {
						$declarations .= 'height: ' . $height . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$elements} .squad-button.left_button",
				static function ( array $value ) use ( $alignments ): string {
					$declarations = '';

					$placement = (string) ( $value['leftButtonIconPlacement'] ?? '' );
					if ( in_array( $placement, array( 'row', 'row-reverse' ), true ) ) {
						$declarations .= 'flex-direction: ' . $placement . ';';
					}

					$gap = self::sanitize_css_length( (string) ( $value['leftButtonIconGap'] ?? '' ) );
					if ( '' !== $gap ) {
						$declarations .= 'gap: ' . $gap . ';';
					}

					$alignment = (string) ( $value['leftButtonElementsAlignment'] ?? '' );
					if ( in_array( $alignment, array_merge( $alignments, array( 'space-between' ) ), true ) ) {
						$declarations .= 'justify-content: ' . $alignment . ';';
					}

					// A width only applies when asked for; otherwise the button fits its text,
					// which is what it does with no declaration at all.
					if ( 'on' === ( $value['leftButtonCustomWidth'] ?? '' ) ) {
						$width = self::sanitize_css_length( (string) ( $value['leftButtonWidth'] ?? '' ) );
						if ( '' !== $width ) {
							$declarations .= 'width: ' . $width . ';';
						}
					}

					return $declarations;
				}
			),
			$rule(
				"{$elements} .squad-button.left_button .et-pb-icon",
				static function ( array $value ): string {
					$declarations = '';

					$color = self::sanitize_css_background( (string) ( $value['leftButtonIconColor'] ?? '' ) );
					if ( '' !== $color ) {
						$declarations .= 'color: ' . $color . ';';
					}

					$size = self::sanitize_css_length( (string) ( $value['leftButtonIconSize'] ?? '' ) );
					if ( '' !== $size ) {
						$declarations .= 'font-size: ' . $size . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$elements} .squad-button.right_button",
				static function ( array $value ) use ( $alignments ): string {
					$declarations = '';

					$placement = (string) ( $value['rightButtonIconPlacement'] ?? '' );
					if ( in_array( $placement, array( 'row', 'row-reverse' ), true ) ) {
						$declarations .= 'flex-direction: ' . $placement . ';';
					}

					$gap = self::sanitize_css_length( (string) ( $value['rightButtonIconGap'] ?? '' ) );
					if ( '' !== $gap ) {
						$declarations .= 'gap: ' . $gap . ';';
					}

					$alignment = (string) ( $value['rightButtonElementsAlignment'] ?? '' );
					if ( in_array( $alignment, array_merge( $alignments, array( 'space-between' ) ), true ) ) {
						$declarations .= 'justify-content: ' . $alignment . ';';
					}

					// A width only applies when asked for; otherwise the button fits its text,
					// which is what it does with no declaration at all.
					if ( 'on' === ( $value['rightButtonCustomWidth'] ?? '' ) ) {
						$width = self::sanitize_css_length( (string) ( $value['rightButtonWidth'] ?? '' ) );
						if ( '' !== $width ) {
							$declarations .= 'width: ' . $width . ';';
						}
					}

					return $declarations;
				}
			),
			$rule(
				"{$elements} .squad-button.right_button .et-pb-icon",
				static function ( array $value ): string {
					$declarations = '';

					$color = self::sanitize_css_background( (string) ( $value['rightButtonIconColor'] ?? '' ) );
					if ( '' !== $color ) {
						$declarations .= 'color: ' . $color . ';';
					}

					$size = self::sanitize_css_length( (string) ( $value['rightButtonIconSize'] ?? '' ) );
					if ( '' !== $size ) {
						$declarations .= 'font-size: ' . $size . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$elements} .squad-button.left_button img.squad-left_button-image",
				static function ( array $value ): string {
					$declarations = '';

					$width = self::sanitize_css_length( (string) ( $value['leftButtonImageWidth'] ?? '' ) );
					if ( '' !== $width ) {
						$declarations .= 'width: ' . $width . ';';
					}

					$height = self::sanitize_css_length( (string) ( $value['leftButtonImageHeight'] ?? '' ) );
					if ( '' !== $height ) {
						$declarations .= 'height: ' . $height . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$elements} .squad-button.right_button img.squad-right_button-image",
				static function ( array $value ): string {
					$declarations = '';

					$width = self::sanitize_css_length( (string) ( $value['rightButtonImageWidth'] ?? '' ) );
					if ( '' !== $width ) {
						$declarations .= 'width: ' . $width . ';';
					}

					$height = self::sanitize_css_length( (string) ( $value['rightButtonImageHeight'] ?? '' ) );
					if ( '' !== $height ) {
						$declarations .= 'height: ' . $height . ';';
					}

					return $declarations;
				}
			),

			// The icon at rest, held out of the layout so the button is no wider while it is
			// hidden, and where it lands once the button is hovered.
			$rule(
				"{$elements} .squad-button.left_button .show-on-hover",
				static function ( array $value ): string {
					if ( 'on' !== ( $value['leftButtonIconOnHover'] ?? '' ) ) {
						return '';
					}

					// How far the icon travels is its own size, and an image's size is a width
					// rather than a font size — the classic builder reads whichever the icon
					// type points at. Sixteen pixels is this module's own default, not the
					// forty the other two assume.
					$is_image  = 'image' === (string) ( $value['leftButtonIconType'] ?? 'icon' );
					$size      = $is_image ? ( $value['leftButtonImageWidth'] ?? '' ) : ( $value['leftButtonIconSize'] ?? '' );
					$move_icon = (string) ( $value['leftButtonIconHoverMoveIcon'] ?? '' );

					return self::icon_reveal_declarations(
						(string) ( $value['leftButtonIconPlacement'] ?? 'row' ),
						(string) $size,
						'on' === $move_icon,
						16
					);
				}
			),
			$rule(
				"{$elements} .squad-button.left_button:hover .show-on-hover",
				static function ( array $value ): string {
					return 'on' === ( $value['leftButtonIconOnHover'] ?? '' )
						? self::icon_reveal_hover_declarations()
						: '';
				}
			),
			// The icon at rest, held out of the layout so the button is no wider while it is
			// hidden, and where it lands once the button is hovered.
			$rule(
				"{$elements} .squad-button.right_button .show-on-hover",
				static function ( array $value ): string {
					if ( 'on' !== ( $value['rightButtonIconOnHover'] ?? '' ) ) {
						return '';
					}

					// How far the icon travels is its own size, and an image's size is a width
					// rather than a font size — the classic builder reads whichever the icon
					// type points at. Sixteen pixels is this module's own default, not the
					// forty the other two assume.
					$is_image  = 'image' === (string) ( $value['rightButtonIconType'] ?? 'icon' );
					$size      = $is_image ? ( $value['rightButtonImageWidth'] ?? '' ) : ( $value['rightButtonIconSize'] ?? '' );
					$move_icon = (string) ( $value['rightButtonIconHoverMoveIcon'] ?? '' );

					return self::icon_reveal_declarations(
						(string) ( $value['rightButtonIconPlacement'] ?? 'row' ),
						(string) $size,
						'on' === $move_icon,
						16
					);
				}
			),
			$rule(
				"{$elements} .squad-button.right_button:hover .show-on-hover",
				static function ( array $value ): string {
					return 'on' === ( $value['rightButtonIconOnHover'] ?? '' )
						? self::icon_reveal_hover_declarations()
						: '';
				}
			),
		);
	}

	/**
	 * Render callback for the Dual Button module.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $attrs    Block attributes.
	 * @param string               $content  Inner content.
	 * @param WP_Block             $block    Parsed block instance.
	 * @param object               $elements ModuleElements instance.
	 *
	 * @return string Rendered HTML.
	 */
	public static function render_callback( array $attrs, string $content, WP_Block $block, $elements ): string {
		try {
			$inner = $attrs['content']['innerContent']['desktop']['value'] ?? array();

			$left_button  = self::render_button( $inner, 'left_button' );
			$right_button = self::render_button( $inner, 'right_button' );
			$separator    = self::render_separator( $inner );

			$html = sprintf(
				'<div class="elements et_pb_with_background">%1$s%2$s%3$s</div>',
				$left_button,
				$separator,
				$right_button
			);

			$style_components = $elements instanceof ModuleElements
				? (string) $elements->style_components( array( 'attrName' => 'module' ) )
				: '';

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
					'children'            => $style_components . $html,
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Dual Button module' );

			return '';
		}
	}
}
