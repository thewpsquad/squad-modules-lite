<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Number Counter Module (Divi 5 / Block API).
 *
 * Renders the same `.squad-counter` shell as the Divi 4 module; the count-up is
 * run client-side by `number-counter.ts`.
 *
 * @since   4.0.0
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

use DiviSquad\Builder\Shared\Modules\Creative\Number_Counter\Counter_Helper;
use DiviSquad\Builder\Version5\Abstracts\Module;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module as DiviModule;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use Throwable;
use WP_Block;
use function absint;
use function esc_attr;
use function esc_url;
use function max;
use function min;
use function sprintf;
use function trim;
use function wp_enqueue_script;

/**
 * Number Counter module class.
 *
 * @since 4.0.0
 */
class Number_Counter extends Module {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 4.0.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/number-counter/';
	}

	/**
	 * Add the module classnames.
	 *
	 * @since 4.0.0
	 *
	 * @param array<string, mixed> $args Classnames arguments.
	 *
	 * @return void
	 */
	public static function module_classnames( array $args ): void {
		$args['classnamesInstance']->add( 'disq_number_counter' );
		$args['classnamesInstance']->add(
			ElementClassnames::classnames(
				array( 'attrs' => $args['attrs']['module']['decoration'] ?? array() )
			)
		);
	}

	/**
	 * Assign the module's frontend script data.
	 *
	 * @since 4.0.0
	 *
	 * @param array<string, mixed> $args Script data arguments.
	 *
	 * @return void
	 */
	public static function module_script_data( array $args ): void {
		$args['elements']->script_data( array( 'attrName' => 'module' ) );
	}

	/**
	 * Register the module style declarations.
	 *
	 * @since 4.0.0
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
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-counter__number",
											'attr'                => $attrs['colors']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value = $params['attrValue'] ?? array();
												$color = self::sanitize_css_background( (string) ( $value['numberColor'] ?? '' ) );

												return '' !== $color ? 'color: ' . $color . ';' : '';
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-counter__icon",
											'attr'                => $attrs['colors']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value = $params['attrValue'] ?? array();
												$color = self::sanitize_css_background( (string) ( $value['iconColor'] ?? '' ) );

												return '' !== $color ? 'color: ' . $color . ';' : '';
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-counter__icon",
											'attr'                => $attrs['counterSettings']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value = (array) ( $params['attrValue'] ?? array() );
												$size  = self::sanitize_css_length( (string) ( $value['mediaSize'] ?? '' ) );

												// An icon is a glyph and an image is a box, so the same
												// setting has to reach both font-size and the box metrics.
												return '' !== $size
													? 'font-size: ' . $size . ';width: ' . $size . ';height: ' . $size . ';'
													: '';
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-counter__icon img",
											'attr'                => $attrs['counterSettings']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value = (array) ( $params['attrValue'] ?? array() );
												$size  = self::sanitize_css_length( (string) ( $value['mediaSize'] ?? '' ) );

												return '' !== $size ? 'width: ' . $size . ';height: ' . $size . ';' : '';
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-counter",
											'attr'                => $attrs['counterSettings']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value        = (array) ( $params['attrValue'] ?? array() );
												$declarations = '';

												// The stylesheet lays the media out with this custom
												// property, so the gap is set once and works for all
												// three media positions.
												$spacing = self::sanitize_css_length( (string) ( $value['mediaSpacing'] ?? '' ) );
												if ( '' !== $spacing ) {
													$declarations .= '--squad-counter-media-gap: ' . $spacing . ';';
												}

												$alignment = (string) ( $value['contentAlignment'] ?? '' );
												if ( in_array( $alignment, array( 'left', 'center', 'right', 'justify' ), true ) ) {
													$declarations .= 'text-align: ' . $alignment . ';';
												}

												return $declarations;
											},
										),
									),
								),
							),
						)
					),
					// Number, prefix/suffix and title text groups, read from the module metadata.
					...static::squad_get_group_styles( $elements ),
					CssStyle::style(
						array(
							'selector' => $args['orderClass'],
							'attr' => $attrs['css'] ?? array(),
						)
					),
				),
			)
		);
	}

	/**
	 * Render callback for the Number Counter module.
	 *
	 * @since 4.0.0
	 *
	 * @param array<string, mixed> $attrs    Block attributes saved by the Visual Builder.
	 * @param string               $content  Inner (child) block content.
	 * @param WP_Block             $block    Parsed block instance.
	 * @param object               $elements ModuleElements instance.
	 *
	 * @return string Rendered HTML.
	 */
	public static function render_callback( array $attrs, string $content, WP_Block $block, $elements ): string {
		try {
			wp_enqueue_script( 'squad-module-number-counter' );

			$inner = $attrs['counterSettings']['innerContent']['desktop']['value'] ?? array();

			$use_media  = (string) ( $inner['useMedia'] ?? 'none' );
			$media_html = '';
			if ( 'icon' === $use_media ) {
				$icon_char = self::resolve_icon( $inner['icon'] ?? array() );
				if ( '' !== $icon_char ) {
					$media_html = sprintf(
						'<span class="squad-counter__icon et-pb-icon">%1$s</span>',
						esc_html( $icon_char )
					);
				}
			} elseif ( 'image' === $use_media ) {
				$image = self::resolve_upload_url( $inner['image'] ?? '' );
				if ( '' !== $image ) {
					$media_html = sprintf(
						'<img class="squad-counter__icon" src="%1$s" alt="%2$s" />',
						esc_url( $image ),
						esc_attr( (string) ( $inner['imageAlt'] ?? '' ) )
					);
				}
			}

			$easing = (string) ( $inner['easing'] ?? 'ease-out' );

			$config = array(
				'start'       => (string) (float) ( $inner['startNumber'] ?? 0 ),
				'end'         => (string) (float) ( $inner['endNumber'] ?? 100 ),
				'duration'    => (string) max( 100, min( 10000, absint( $inner['duration'] ?? 2000 ) ) ),
				'easing'      => Counter_Helper::is_valid_easing( $easing ) ? $easing : 'ease-out',
				'separator'   => Counter_Helper::separator_char( (string) ( $inner['thousandsSeparator'] ?? 'comma' ) ),
				'decimal_sep' => Counter_Helper::decimal_char( (string) ( $inner['decimalSeparator'] ?? 'dot' ) ),
				'decimals'    => (string) max( 0, min( 4, absint( $inner['decimalPlaces'] ?? 0 ) ) ),
			);

			$shell = Counter_Helper::build_shell(
				$config,
				$use_media,
				(string) ( $inner['mediaPosition'] ?? 'above' ),
				(string) ( $inner['title'] ?? '' ),
				(string) ( $inner['titlePosition'] ?? 'below' ),
				(string) ( $inner['numberPrefix'] ?? '' ),
				(string) ( $inner['numberSuffix'] ?? '' ),
				$media_html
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
					'classnamesFunction'  => array( static::class, 'module_classnames' ),
					'stylesComponent'     => array( static::class, 'module_styles' ),
					'scriptDataComponent' => array( static::class, 'module_script_data' ),
					'children'            => $style_components . $shell,
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Number Counter module' );

			return '';
		}
	}
}
