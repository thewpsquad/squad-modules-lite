<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Typing Text Module (Divi 5 / Block API).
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
use DiviSquad\Utils\Divi;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module as DiviModule;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use Throwable;
use WP_Block;
use function absint;
use function count;
use function esc_attr;
use function in_array;
use function is_array;
use function wp_enqueue_script;
use function wp_json_encode;
use function wp_kses_post;

/**
 * Typing Text Module class.
 *
 * @since 3.4.0
 */
class Typing_Text extends Module {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/typing-text/';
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
		$args['classnamesInstance']->add( 'disq_typing_text' );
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
								'advancedStyles' => self::squad_text_styles( $args, $attrs ),
							),
						)
					),
					$elements->style( array( 'attrName' => 'textWrapper' ) ),
					$elements->style(
						array(
							'attrName'   => 'prefixElement',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .text-elements .text-item.prefix-element",
											'attr'                => $attrs['prefixElement']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_clip_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'typedElement',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .text-elements .text-item.typing-element",
											'attr'                => $attrs['typedElement']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_clip_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'suffixElement',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .text-elements .text-item.suffix-element",
											'attr'                => $attrs['suffixElement']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_clip_declarations( $params['attrValue'] ?? array() );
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
	 * Filling and outlining one piece of the text yourself.
	 *
	 * The classic builder calls this text clip: instead of letting the text colour paint the
	 * letters, the inside is a fill colour and the edge is a stroke, and the module's background
	 * can be shown through the letters rather than behind them. It is three CSS properties, all
	 * `-webkit-` prefixed, and none of them is something Divi has a decoration for.
	 *
	 * They are written `!important`, as the classic builder writes them. Divi emits its own
	 * `color` for these elements from the typography group, and on the same selector the fill
	 * has to win or the setting appears to do nothing.
	 *
	 * Nothing is written unless the feature is switched on, so a module that never used it
	 * carries no extra CSS.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed $value The element's stored content attributes.
	 *
	 * @return string The declarations, or an empty string.
	 */
	protected static function squad_clip_declarations( $value ): string {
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

		$width = self::sanitize_css_length( (string) ( $clip['strokeWidth'] ?? '' ) );

		if ( '' === $width && 1 === preg_match( '/^\d+(\.\d+)?$/', trim( (string) ( $clip['strokeWidth'] ?? '' ) ) ) ) {
			$width = trim( (string) $clip['strokeWidth'] ) . 'px';
		}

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
	 * A colour field has a small set of legitimate shapes, so this checks for one of them
	 * rather than scrubbing whatever arrived — which would leave `red; position: fixed` looking
	 * almost like a colour.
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
	 * The layout and cursor rules the classic builder exposes for the three text pieces.
	 *
	 * Divi's decoration groups cover the module box and the four spacing groups cover the
	 * pieces; what is left is how the row is aligned, how far apart the pieces sit, how
	 * each one flows, and how the typing cursor looks — all of which are this module's own
	 * markup.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $args  Style arguments, for the order class.
	 * @param array<string, mixed> $attrs Block attributes.
	 *
	 * @return array<int, array<string, mixed>> Advanced style definitions.
	 */
	protected static function squad_text_styles( array $args, array $attrs ): array {
		$order_class = (string) ( $args['orderClass'] ?? '' );
		$attr        = $attrs['content']['innerContent'] ?? array();
		$elements    = "{$order_class} .text-elements";
		$cursor      = "{$elements} .typing-element .typed-cursor";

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

		/**
		 * A `display` declaration, restricted to the values the field offers.
		 *
		 * @param string $value Raw field value.
		 *
		 * @return string
		 */
		$display = static function ( string $value ): string {
			return in_array( $value, array( 'inline', 'inline-block', 'block' ), true )
				? 'display: ' . $value . ';'
				: '';
		};

		return array(
			$rule(
				$elements,
				static function ( array $value ): string {
					$alignment = (string) ( $value['horizontalAlignment'] ?? '' );

					return in_array( $alignment, array( 'flex-start', 'center', 'flex-end' ), true )
						? 'justify-content: ' . $alignment . ';'
						: '';
				}
			),
			$rule(
				// The gap is drawn as a spacer either side of the typed text rather than a
				// flex gap, which is how the classic builder keeps it out of the run of text.
				"{$elements} .text-container .text-item:first-child:after, {$elements} .text-container .text-item:last-child:before",
				static function ( array $value ): string {
					$gap = self::sanitize_css_length( (string) ( $value['textGap'] ?? '' ) );

					return '' !== $gap ? 'width: ' . $gap . ';' : '';
				}
			),
			$rule(
				"{$elements} .text-item.prefix-element",
				static function ( array $value ) use ( $display ): string {
					return $display( (string) ( $value['prefixDisplayType'] ?? '' ) );
				}
			),
			$rule(
				"{$elements} .text-item.typing-element",
				static function ( array $value ) use ( $display ): string {
					return $display( (string) ( $value['typedDisplayType'] ?? '' ) );
				}
			),
			$rule(
				"{$elements} .text-item.suffix-element",
				static function ( array $value ) use ( $display ): string {
					return $display( (string) ( $value['suffixDisplayType'] ?? '' ) );
				}
			),
			$rule(
				$cursor,
				static function ( array $value ): string {
					$declarations = '';

					$color = self::sanitize_css_background( (string) ( $value['customCursorIconColor'] ?? '' ) );
					if ( '' !== $color ) {
						$declarations .= 'color: ' . $color . ';';
					}

					$size = self::sanitize_css_length( (string) ( $value['customCursorIconSize'] ?? '' ) );
					if ( '' !== $size ) {
						$declarations .= 'font-size: ' . $size . ';';
					}

					$gap = self::sanitize_css_length( (string) ( $value['customCursorIconTextGap'] ?? '' ) );
					if ( '' !== $gap ) {
						$declarations .= 'margin-left: ' . $gap . ';';
					}

					/*
					 * A chosen icon is an ETmodules glyph, so the cursor needs that typeface
					 * for the character the render put there to draw as the icon.
					 */
					if ( 'on' === (string) ( $value['customCursorIconEnable'] ?? 'off' ) ) {
						$declarations .= 'font-family: ETmodules !important;';
					}

					return $declarations;
				}
			),
		);
	}

	/**
	 * Render callback for the Typing Text module.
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

			$prefix_content = self::render_prefix_text( $inner );
			$typed_content  = self::render_typed_text( $inner );
			$suffix_content = self::render_suffix_text( $inner );

			if ( '' === $prefix_content && '' === $typed_content && '' === $suffix_content ) {
				return '';
			}

			// Load the Typed.js powered frontend script (registered by the builder assets).
			wp_enqueue_script( 'squad-module-typing-text' );

			$allowed_tags = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'div' );
			$level        = $inner['textElementTag'] ?? 'h2';
			if ( ! in_array( $level, $allowed_tags, true ) ) {
				$level = 'h2';
			}

			$html = sprintf(
				'<div class="text-elements et_pb_with_background"><%4$s class="text-container">%1$s%2$s%3$s</%4$s></div>',
				$prefix_content,
				$typed_content,
				$suffix_content,
				esc_attr( $level )
			);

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
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Typing Text module' );

			return '';
		}
	}

	/**
	 * Render the prefix (before) text element.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $inner Inner content values.
	 *
	 * @return string
	 */
	protected static function render_prefix_text( array $inner ): string {
		$prefix_text = $inner['prefixText'] ?? '';
		if ( '' === $prefix_text ) {
			return '';
		}

		return sprintf(
			'<span class="text-item prefix-element et_pb_with_background">%1$s</span>',
			wp_kses_post( $prefix_text )
		);
	}

	/**
	 * Render the typed text element with the Typed.js data attributes.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $inner Inner content values.
	 *
	 * @return string
	 */
	protected static function render_typed_text( array $inner ): string {
		$phrases = $inner['typingText'] ?? array();
		if ( ! is_array( $phrases ) || count( $phrases ) === 0 ) {
			return '';
		}

		$typed_options = wp_json_encode(
			array(
				'typeSpeed'    => absint( $inner['typingSpeed'] ?? 100 ),
				'startDelay'   => absint( $inner['typingStartDelay'] ?? 0 ),
				'backSpeed'    => absint( $inner['typingBackSpeed'] ?? 50 ),
				'backDelay'    => absint( $inner['typingBackDelay'] ?? 500 ),
				'fadeOutDelay' => absint( $inner['typingFadeOutDelay'] ?? 500 ),
				'shuffle'      => $inner['typingShuffle'] ?? 'off',
				'fadeOut'      => $inner['typingFadeOut'] ?? 'off',
				'loop'         => $inner['typingLoop'] ?? 'off',
				'showCursor'   => $inner['typingCursor'] ?? 'on',
			)
		);

		$cursor_icon = '|';
		if ( 'off' !== ( $inner['typingCursor'] ?? 'on' ) ) {
			$cursor_icon = $inner['typingCursorCharacter'] ?? '|';

			/*
			 * A chosen icon replaces the character outright: the cursor is a single node,
			 * so the glyph and the character cannot both occupy it. The typeface comes from
			 * the CSS rule this module emits for `.typed-cursor`.
			 */
			if ( 'on' === (string) ( $inner['customCursorIconEnable'] ?? 'off' ) ) {
				$icon_glyph = self::resolve_icon( $inner['typingCursorIcon'] ?? array() );
				if ( '' !== $icon_glyph ) {
					$cursor_icon = $icon_glyph;
					Divi::inject_fa_icons( $inner['typingCursorIcon'] ?? array() );
				}
			}
		}

		$typed_extra_options = wp_json_encode(
			array(
				'strings'       => wp_json_encode( $phrases ),
				'remove_cursor' => $inner['removeCursorOnEnd'] ?? 'off',
				'cursorChar'    => $cursor_icon,
			)
		);

		return sprintf(
			'<span class="text-item typing-element et_pb_with_background" data-typed-options="%1$s" data-typed-extra-options="%2$s"><span class="typed-text"></span></span>',
			esc_attr( (string) $typed_options ),
			esc_attr( (string) $typed_extra_options )
		);
	}

	/**
	 * Render the suffix (after) text element.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $inner Inner content values.
	 *
	 * @return string
	 */
	protected static function render_suffix_text( array $inner ): string {
		$suffix_text = $inner['suffixText'] ?? '';
		if ( '' === $suffix_text ) {
			return '';
		}

		return sprintf(
			'<span class="text-item suffix-element et_pb_with_background">%1$s</span>',
			wp_kses_post( $suffix_text )
		);
	}
}
