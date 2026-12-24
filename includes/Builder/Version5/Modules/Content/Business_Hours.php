<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Business Hours Module (Divi 5 / Block API).
 *
 * Native Divi 5 parent module. Renders the title and the day-rows wrapper; the
 * child Business Day modules render into the wrapper.
 *
 * @since   3.4.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Version5\Modules\Content;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

// Bail when the Divi 5 framework is not present (e.g. running under Divi 4).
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
use function esc_html__;
use function wp_kses_post;

/**
 * Business Hours Module class.
 *
 * @since 3.4.0
 */
class Business_Hours extends Module {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/business-hours/';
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
		$args['classnamesInstance']->add( 'disq_business_hours' );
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
					$elements->style( array( 'attrName' => 'dayWrapper' ) ),
					$elements->style( array( 'attrName' => 'bhTitleWrapper' ) ),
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
	 * A length, treating a bare number as pixels.
	 *
	 * @since 5.0.0
	 *
	 * @param string $value The stored value.
	 *
	 * @return string
	 */
	protected static function squad_divider_length( string $value ): string {
		$raw = trim( $value );

		if ( 1 === preg_match( '/^\d+(\.\d+)?$/', $raw ) ) {
			return "{$raw}px";
		}

		return self::sanitize_css_length( $raw );
	}

	/**
	 * A colour, or an empty string.
	 *
	 * Checked for one of the shapes a colour field produces rather than scrubbed of the
	 * characters that would break out of a declaration.
	 *
	 * @since 5.0.0
	 *
	 * @param string $value The stored value.
	 *
	 * @return string
	 */
	protected static function squad_divider_colour( string $value ): string {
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
	 * The layout rules the classic builder exposes on the parent module.
	 *
	 * The day rows belong to the child modules, but their spacing, alignment and column
	 * widths are set once here — that is how the classic builder behaves, and it is why
	 * these selectors reach into the children rather than styling this module's own box.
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
		$attr        = $attrs['bhLayout']['innerContent'] ?? array();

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
			$rule(
				"{$order_class} .squad-list-container",
				static function ( array $value ): string {
					$gap = self::sanitize_css_length( (string) ( $value['dayElementsGap'] ?? '' ) );

					return '' !== $gap ? 'gap: ' . $gap . ';' : '';
				}
			),
			$rule(
				"{$order_class} .squad-bh-elements",
				static function ( array $value ): string {
					$gap = self::sanitize_css_length( (string) ( $value['wrapperGap'] ?? '' ) );

					return '' !== $gap ? 'gap: ' . $gap . ';' : '';
				}
			),
			$rule(
				"{$order_class} .day-elements .day-name-text",
				static function ( array $value ): string {
					$width = self::sanitize_css_length( (string) ( $value['dayTextWidth'] ?? '' ) );

					return '' !== $width ? 'width: ' . $width . ';' : '';
				}
			),
			$rule(
				"{$order_class} .day-elements .day-element-time",
				static function ( array $value ): string {
					$width = self::sanitize_css_length( (string) ( $value['timeTextWidth'] ?? '' ) );

					return '' !== $width ? 'width: ' . $width . ';' : '';
				}
			),
			$rule(
				"{$order_class} .day-elements .day-element-divider",
				static function ( array $value ): string {
					// The child renders this element for every day; the switch decides whether it
					// is seen, which is what the classic builder does rather than making the
					// child read a parent setting.
					return 'on' === ( $value['showDivider'] ?? 'off' ) ? '' : 'display: none;';
				}
			),
			$rule(
				"{$order_class} .day-elements .day-element-divider:before",
				static function ( array $value ): string {
					if ( 'on' !== ( $value['showDivider'] ?? 'off' ) ) {
						return '';
					}

					$declarations = '';
					$colour       = self::squad_divider_colour( (string) ( $value['dividerColor'] ?? '' ) );

					if ( '' !== $colour ) {
						$declarations .= 'border-top-color: ' . $colour . ';';
					}

					$style = (string) ( $value['dividerStyle'] ?? '' );

					if ( in_array( $style, array( 'solid', 'dashed', 'dotted', 'double', 'groove', 'ridge', 'inset', 'outset' ), true ) ) {
						$declarations .= 'border-top-style: ' . $style . ';';
					}

					$weight = self::squad_divider_length( (string) ( $value['dividerWeight'] ?? '' ) );

					if ( '' !== $weight ) {
						// Height as well as border width: the element is the line, so a thicker
						// border inside a 1px box clips it.
						$declarations .= 'border-top-width: ' . $weight . ';height: ' . $weight . ';';
					}

					$max_width = self::squad_divider_length( (string) ( $value['dividerMaxWidth'] ?? '' ) );

					if ( '' !== $max_width ) {
						$declarations .= 'max-width: ' . $max_width . ';';
					}

					$radius = self::squad_divider_length( (string) ( $value['dividerBorderRadius'] ?? '' ) );

					if ( '' !== $radius ) {
						$declarations .= 'border-radius: ' . $radius . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$order_class} .day-elements",
				static function ( array $value ): string {
					$alignment = (string) ( $value['dayWrapperTextOrientation'] ?? '' );

					return in_array( $alignment, array( 'left', 'center', 'right', 'justify' ), true )
						? 'text-align: ' . $alignment . ';'
						: '';
				}
			),
		);
	}

	/**
	 * Render callback for the Business Hours module.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $attrs                 Block attributes.
	 * @param string               $child_modules_content Rendered child (Business Day) content.
	 * @param WP_Block             $block                 Parsed block instance.
	 * @param ModuleElements       $elements              ModuleElements instance.
	 *
	 * @return string Rendered HTML.
	 */
	public static function render_callback( array $attrs, string $child_modules_content, WP_Block $block, $elements ): string {
		try {
			$title_attrs = $attrs['bhTitle']['innerContent']['desktop']['value'] ?? array();
			$title_html  = '';

			if ( 'on' === ( $title_attrs['titleEnable'] ?? 'off' ) && '' !== ( $title_attrs['title'] ?? '' ) ) {
				$allowed_tags = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'div' );
				$title_tag    = (string) ( $title_attrs['titleTag'] ?? 'h2' );
				$title_tag    = in_array( $title_tag, $allowed_tags, true ) ? $title_tag : 'h2';

				$title_html = sprintf(
					'<div class="bh-element bh-title-wrapper"><%1$s class="bh-title-text">%2$s</%1$s></div>',
					$title_tag,
					wp_kses_post( $title_attrs['title'] )
				);
			}

			$days = '' !== trim( $child_modules_content )
				? $child_modules_content
				: sprintf( '<div class="squad-notice">%s</div>', esc_html__( 'Add one or more business day.', 'squad-modules-for-divi' ) );

			$bh_html = sprintf(
				'<div class="squad-bh-elements">%1$s<div class="squad-list-container business-days">%2$s</div></div>',
				$title_html,
				$days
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
					'children'            => $elements->style_components( array( 'attrName' => 'module' ) ) . $bh_html,
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Business Hours module' );

			return '';
		}
	}
}
