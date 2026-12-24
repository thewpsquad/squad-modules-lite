<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Flip Box Module (Divi 5 / Block API).
 *
 * Native Divi 5 implementation of the Flip Box module. Renders the front/back
 * slide structure server-side via the render callback. Flip-animation styling is
 * layered in by the module styles (see styling increment).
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
use function esc_attr;
use function esc_url;
use function implode;
use function wp_kses_post;

/**
 * Flip Box Module class.
 *
 * @since 3.4.0
 */
class Flip_Box extends Module {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/flip-box/';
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
		$classnames_instance = $args['classnamesInstance'];
		$attrs               = $args['attrs'];

		$classnames_instance->add( 'disq_flip_box' );
		$classnames_instance->add(
			ElementClassnames::classnames(
				array(
					'attrs' => $attrs['module']['decoration'] ?? array(),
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
		$elements = $args['elements'];

		$elements->script_data(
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
								'disabledOn' => array(
									'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
								),
							),
						)
					),

					/*
					 * Per-side element styling.
					 *
					 * Each of these is a design group the module declares. The classic builder
					 * has always styled the two sides separately; Divi 5 carried only
					 * module-level decorations, so a background, a title colour or a button
					 * style applied to both sides at once or not at all.
					 */
					$elements->style(
						array(
							'attrName'   => 'frontSlide',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide",
											'attr'                => $attrs['frontSlide']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::layout_declarations( $params['attrValue'] ?? array(), 'slide' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .squad-icon-wrapper",
											'attr'                => $attrs['frontSlide']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::layout_declarations( $params['attrValue'] ?? array(), 'iconWrapper' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .slide-icon-element",
											'attr'                => $attrs['frontSlide']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::layout_declarations( $params['attrValue'] ?? array(), 'iconElement' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .flip-slide-container",
											'attr'                => $attrs['frontSlide']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::layout_declarations( $params['attrValue'] ?? array(), 'container' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .slide-icon-image",
											'attr'                => $attrs['frontSlide']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::layout_declarations( $params['attrValue'] ?? array(), 'image' );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'backSlide',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide",
											'attr'                => $attrs['backSlide']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::layout_declarations( $params['attrValue'] ?? array(), 'slide' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .squad-icon-wrapper",
											'attr'                => $attrs['backSlide']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::layout_declarations( $params['attrValue'] ?? array(), 'iconWrapper' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .slide-icon-element",
											'attr'                => $attrs['backSlide']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::layout_declarations( $params['attrValue'] ?? array(), 'iconElement' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .flip-slide-container",
											'attr'                => $attrs['backSlide']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::layout_declarations( $params['attrValue'] ?? array(), 'container' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .slide-icon-image",
											'attr'                => $attrs['backSlide']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::layout_declarations( $params['attrValue'] ?? array(), 'image' );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'frontIcon',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .squad-icon-wrapper",
											'attr'                => $attrs['frontIcon']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::placement_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					$elements->style( array( 'attrName' => 'frontIconArea' ) ),
					$elements->style( array( 'attrName' => 'backIconArea' ) ),
					$elements->style(
						array(
							'attrName'   => 'frontTitle',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .slide-title-wrapper",
											'attr'                => $attrs['frontTitle']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::placement_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'frontSubTitle',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .slide-subtitle-wrapper",
											'attr'                => $attrs['frontSubTitle']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::placement_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'frontBody',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .slide-content-wrapper",
											'attr'                => $attrs['frontBody']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::placement_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'frontButton',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .slide-button-wrapper",
											'attr'                => $attrs['frontButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::placement_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .squad-button",
											'attr'                => $attrs['frontButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'button' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .squad-button .squad-button-icon",
											'attr'                => $attrs['frontButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'icon' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .squad-button .squad-button-image",
											'attr'                => $attrs['frontButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'image' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .slide-button-wrapper",
											'attr'                => $attrs['frontButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'wrapper' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											// The icon at rest, held out of the layout so the
											// button is no wider while it is hidden.
											'selector'            => "{$args['orderClass']} .front-slide .squad-button .show-on-hover",
											'attr'                => $attrs['frontButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'reveal' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .front-slide .squad-button:hover .show-on-hover",
											'attr'                => $attrs['frontButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'revealHover' );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'backIcon',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .squad-icon-wrapper",
											'attr'                => $attrs['backIcon']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::placement_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'backTitle',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .slide-title-wrapper",
											'attr'                => $attrs['backTitle']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::placement_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'backSubTitle',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .slide-subtitle-wrapper",
											'attr'                => $attrs['backSubTitle']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::placement_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'backBody',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .slide-content-wrapper",
											'attr'                => $attrs['backBody']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::placement_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),
					$elements->style(
						array(
							'attrName'   => 'backButton',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .slide-button-wrapper",
											'attr'                => $attrs['backButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::placement_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .squad-button",
											'attr'                => $attrs['backButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'button' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .squad-button .squad-button-icon",
											'attr'                => $attrs['backButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'icon' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .squad-button .squad-button-image",
											'attr'                => $attrs['backButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'image' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .slide-button-wrapper",
											'attr'                => $attrs['backButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'wrapper' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											// The icon at rest, held out of the layout so the
											// button is no wider while it is hidden.
											'selector'            => "{$args['orderClass']} .back-slide .squad-button .show-on-hover",
											'attr'                => $attrs['backButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'reveal' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .back-slide .squad-button:hover .show-on-hover",
											'attr'                => $attrs['backButton']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::button_declarations( $params['attrValue'] ?? array(), 'revealHover' );
											},
										),
									),
								),
							),
						)
					),

					// Flip — how long the flip takes, and how it eases.
					$elements->style(
						array(
							'attrName'   => 'flip',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .flip-box-slides, {$args['orderClass']} .flip-box-slides .flip-slide",
											'attr'                => $attrs['flip']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::transition_declarations( $params['attrValue'] ?? array() );
											},
										),
									),
								),
							),
						)
					),

					// Flip — per-instance dynamic settings.
					$elements->style(
						array(
							'attrName'   => 'flip',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .flip-box",
											'attr'                => $attrs['flip']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value  = $params['attrValue'] ?? array();
												$height = self::sanitize_css_length( (string) ( $value['customHeight'] ?? '' ) );

												return ( 'on' === ( $value['customHeightEnable'] ?? '' ) && '' !== $height )
													? "height:{$height};"
													: '';
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .flip-box .flip-box-slides .flip-slide",
											'attr'                => $attrs['flip']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value        = $params['attrValue'] ?? array();
												$declarations = '';

												$allowed_h = array( 'flex-start', 'center', 'flex-end', 'space-between', 'space-around' );
												$h_align   = (string) ( $value['horizontalAlignment'] ?? '' );
												if ( '' !== $h_align && in_array( $h_align, $allowed_h, true ) ) {
													$declarations .= 'justify-content: ' . $h_align . ';';
												}
												$allowed_v = array( 'flex-start', 'center', 'flex-end', 'stretch' );
												$v_align   = (string) ( $value['verticalAlignment'] ?? '' );
												if ( '' !== $v_align && in_array( $v_align, $allowed_v, true ) ) {
													$declarations .= 'align-items: ' . $v_align . ';';
												}

												return $declarations;
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .flip-box.flip-3d-content-effect .flip-slide .flip-slide-inner",
											'attr'                => $attrs['flip']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value = $params['attrValue'] ?? array();

												if ( 'on' !== ( $value['enable3d'] ?? '' ) ) {
													return '';
												}

												$translate_z = preg_replace( '/[^0-9.]/', '', (string) ( $value['translateZ'] ?? '50' ) );
												$scale       = preg_replace( '/[^0-9.]/', '', (string) ( $value['scale'] ?? '0.9' ) );
												$translate_z = '' !== $translate_z ? $translate_z . 'px' : '50px';
												$scale       = '' !== $scale ? $scale : '0.9';

												return "transform: translateZ($translate_z) scale($scale);";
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
	 * Render callback for the Flip Box module.
	 *
	 * @since 3.4.0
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
			$flip_html = self::render_flip_box( $attrs );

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
					'children'            => $style_components . $flip_html,
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Flip Box module' );

			return '';
		}
	}

	/**
	 * Build the flip box markup from Divi 5 attributes.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $attrs Block attributes.
	 *
	 * @return string
	 */
	private static function render_flip_box( array $attrs ): string {
		$flip         = $attrs['flip']['innerContent']['desktop']['value'] ?? array();
		$front        = $attrs['front']['innerContent']['desktop']['value'] ?? array();
		$back         = $attrs['back']['innerContent']['desktop']['value'] ?? array();
		$front_button = $attrs['frontButton']['innerContent']['desktop']['value'] ?? array();
		$back_button  = $attrs['backButton']['innerContent']['desktop']['value'] ?? array();

		$animation_type = $flip['animationType'] ?? 'rotate';
		$direction      = $flip['direction'] ?? 'right';

		$classes = array( 'flip-box', $animation_type, $direction );

		if ( 'rotate' === $animation_type && 'on' === ( $flip['enable3d'] ?? 'off' ) ) {
			$classes[] = 'flip-3d-content-effect';
		}
		if ( 'slide' === $animation_type && 'on' === ( $flip['moveBothSlides'] ?? 'off' ) ) {
			$classes[] = 'flip-slide-move-both';
		}
		if ( 'on' === ( $flip['swapSlide'] ?? 'off' ) ) {
			$classes[] = 'swap-slide';
		}

		$front_slide = self::render_slide( 'front', $front, $front_button );
		$back_slide  = self::render_slide( 'back', $back, $back_button );

		return sprintf(
			'<div class="%1$s"><div class="flip-box-slides">%2$s%3$s</div></div>',
			esc_attr( implode( ' ', $classes ) ),
			$front_slide,
			$back_slide
		);
	}

	/**
	 * A colour, or an empty string.
	 *
	 * `sanitize_css_background()` removes the characters that would break out of a declaration,
	 * which leaves `red; position: fixed` as the harmless but meaningless `red position: fixed`.
	 * A colour field has a small set of legitimate shapes, so this checks for one of them
	 * instead of scrubbing whatever arrived: a hex value, a colour function, or a keyword.
	 *
	 * @since 5.0.0
	 *
	 * @param string $value The stored value.
	 *
	 * @return string The colour, or an empty string when it is not one.
	 */
	protected static function sanitize_colour( string $value ): string {
		$raw = trim( $value );

		if ( '' === $raw || 1 === preg_match( '/[;{}:]/', $raw ) ) {
			return '';
		}

		$shapes = array(
			'/^#[0-9a-fA-F]{3,8}$/',
			'/^(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]+\)$/i',
			'/^[a-zA-Z]+$/',
		);

		foreach ( $shapes as $shape ) {
			if ( 1 === preg_match( $shape, $raw ) ) {
				return $raw;
			}
		}

		return '';
	}

	/**
	 * How a slide's button is laid out, and how its icon looks.
	 *
	 * Divi styles the button itself through its `button` decoration; what it has no decoration
	 * for is the icon inside it and how the two are arranged. The classic builder writes all of
	 * this directly, on `.squad-slide-button` — Divi 5 renders `.squad-button`, so the selectors
	 * are not interchangeable between the two builders.
	 *
	 * One deviation: the classic builder sizes the button icon with a margin on a
	 * `show-on-hover` wrapper, part of a hover-reveal mechanic Divi 5 does not render. Here the
	 * size is the icon's own `font-size`, which is what the setting means.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed  $value The button's stored attributes.
	 * @param string $part  Which selector is being written: `button`, `icon` or `wrapper`.
	 *
	 * @return string The declarations, or an empty string when none apply.
	 */
	protected static function button_declarations( $value, string $part ): string {
		$button       = (array) $value;
		$declarations = array();

		if ( 'reveal' === $part || 'revealHover' === $part ) {
			if ( 'on' !== ( $button['iconOnHover'] ?? '' ) ) {
				return '';
			}

			if ( 'revealHover' === $part ) {
				return self::icon_reveal_hover_declarations();
			}

			// How far the icon travels is its own size, and an image's size is a width rather
			// than a font size — the classic builder reads whichever the icon type points at.
			$is_image  = 'image' === (string) ( $button['iconType'] ?? 'icon' );
			$size      = $is_image ? ( $button['imageWidth'] ?? '' ) : ( $button['iconSize'] ?? '' );
			$move_icon = (string) ( $button['iconHoverMoveIcon'] ?? '' );

			return self::icon_reveal_declarations(
				(string) ( $button['iconPlacement'] ?? 'row' ),
				(string) $size,
				'on' === $move_icon
			);
		}

		if ( 'button' === $part ) {
			$placement = (string) ( $button['iconPlacement'] ?? '' );

			if ( in_array( $placement, array( 'row', 'row-reverse' ), true ) ) {
				$declarations[] = "flex-direction:{$placement};";
			}

			$gap = self::layout_length( (string) ( $button['iconGap'] ?? '' ) );

			if ( '' !== $gap ) {
				$declarations[] = "gap:{$gap};";
			}

			$alignment = (string) ( $button['elementsAlignment'] ?? '' );

			if ( in_array( $alignment, array( 'flex-start', 'center', 'flex-end', 'space-between' ), true ) ) {
				$declarations[] = "justify-content:{$alignment};";
			}

			// A width only applies when the author asked for one; otherwise the button fits its
			// text, which is what it does without any declaration at all.
			if ( 'on' === ( $button['customWidth'] ?? '' ) ) {
				$width = self::layout_length( (string) ( $button['width'] ?? '' ) );

				if ( '' !== $width ) {
					$declarations[] = "width:{$width};";
				}
			}
		}

		if ( 'image' === $part ) {
			$width = self::layout_length( (string) ( $button['imageWidth'] ?? '' ) );

			if ( '' !== $width ) {
				$declarations[] = "width:{$width};";
			}

			$height = self::layout_length( (string) ( $button['imageHeight'] ?? '' ) );

			if ( '' !== $height ) {
				$declarations[] = "height:{$height};";
			}
		}

		if ( 'icon' === $part ) {
			$color = self::sanitize_colour( (string) ( $button['iconColor'] ?? '' ) );

			if ( '' !== $color ) {
				$declarations[] = "color:{$color};";
			}

			$size = self::layout_length( (string) ( $button['iconSize'] ?? '' ) );

			if ( '' !== $size ) {
				$declarations[] = "font-size:{$size};";
			}
		}

		if ( 'wrapper' === $part ) {
			$alignment = (string) ( $button['horizontalAlignment'] ?? '' );

			if ( in_array( $alignment, array( 'flex-start', 'center', 'flex-end' ), true ) ) {
				$declarations[] = "justify-content:{$alignment};";
			}
		}

		return implode( '', $declarations );
	}

	/**
	 * A layout length, treating a bare number as pixels.
	 *
	 * `sanitize_css_length()` refuses a value with no unit, which is right for a field that
	 * always carries one. A range field does not always: with its unit cleared it stores the
	 * number alone, and the classic builder wrote that as pixels. Dropping it instead would
	 * lose the setting silently, so the unit is supplied rather than the value discarded.
	 *
	 * @since 5.0.0
	 *
	 * @param string $value The stored value.
	 *
	 * @return string A CSS length, or an empty string.
	 */
	protected static function layout_length( string $value ): string {
		$raw = trim( $value );

		if ( 1 === preg_match( '/^\d+(\.\d+)?$/', $raw ) ) {
			return "{$raw}px";
		}

		return self::sanitize_css_length( $raw );
	}

	/**
	 * How a slide arranges the icon, the image and the text it holds.
	 *
	 * The classic builder drives all of this with flexbox on the slide and on the icon area,
	 * and Divi has no decoration for a gap, a flex-direction or an align-items. Each value goes
	 * to the element the classic builder targets, except the icon area width: the classic
	 * markup has an outer container that Divi 5 does not render, so the width lands on the icon
	 * wrapper, which is the honest equivalent.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed  $value The slide's stored layout attributes.
	 * @param string $part  Which selector is being written: `slide`, `iconWrapper`, `iconElement`,
	 *                      `container` or `image`.
	 *
	 * @return string The declarations, or an empty string when none apply.
	 */
	protected static function layout_declarations( $value, string $part ): string {
		$layout       = (array) $value;
		$declarations = array();

		$placement = (string) ( $layout['iconPlacement'] ?? '' );
		$horizontal = (string) ( $layout['iconHorizontalAlignment'] ?? '' );
		$vertical   = (string) ( $layout['iconVerticalAlignment'] ?? '' );
		$orientation = (string) ( $layout['textOrientation'] ?? '' );

		if ( 'slide' === $part ) {
			if ( in_array( $placement, array( 'row', 'row-reverse', 'column', 'column-reverse' ), true ) ) {
				$declarations[] = "flex-direction:{$placement};";
			}

			$gap = self::layout_length( (string) ( $layout['iconTextGap'] ?? '' ) );

			if ( '' !== $gap ) {
				$declarations[] = "gap:{$gap};";
			}
		}

		if ( 'iconWrapper' === $part ) {
			if ( in_array( $horizontal, array( 'left', 'center', 'right' ), true ) ) {
				$declarations[] = "text-align:{$horizontal};";
			}

			$width = self::layout_length( (string) ( $layout['iconWrapperWidth'] ?? '' ) );

			if ( '' !== $width ) {
				$declarations[] = "width:{$width};";
			}
		}

		if ( 'iconElement' === $part && in_array( $vertical, array( 'flex-start', 'center', 'flex-end' ), true ) ) {
			$declarations[] = "align-items:{$vertical};";
		}

		if ( 'container' === $part ) {
			if ( in_array( $orientation, array( 'left', 'center', 'right', 'justify' ), true ) ) {
				$declarations[] = "text-align:{$orientation};";
			}

			$inner = self::layout_length( (string) ( $layout['itemInnerGap'] ?? '' ) );

			if ( '' !== $inner ) {
				$declarations[] = "gap:{$inner};";
			}
		}

		if ( 'image' === $part ) {
			$width  = self::layout_length( (string) ( $layout['imageWidth'] ?? '' ) );
			$height = self::layout_length( (string) ( $layout['imageHeight'] ?? '' ) );

			if ( '' !== $width ) {
				$declarations[] = "width:{$width};";
			}

			if ( '' !== $height ) {
				$declarations[] = "height:{$height};";
			}
		}

		return implode( '', $declarations );
	}

	/**
	 * How long the flip takes, how long it waits, and how it eases.
	 *
	 * The classic builder has offered these three since it shipped; Divi 5 animated on whatever
	 * the stylesheet happened to say. Both the slides container and each slide are targeted
	 * because which of the two actually transitions depends on the animation type — the classic
	 * builder switches selector on exactly that condition.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed $value The flip settings.
	 *
	 * @return string The declarations, or an empty string when none are set.
	 */
	protected static function transition_declarations( $value ): string {
		$settings     = (array) $value;
		$declarations = array();

		if ( isset( $settings['transitionDuration'] ) && is_numeric( $settings['transitionDuration'] ) ) {
			$declarations[] = 'transition-duration:' . absint( $settings['transitionDuration'] ) . 'ms;';
		}

		if ( isset( $settings['transitionDelay'] ) && is_numeric( $settings['transitionDelay'] ) ) {
			$declarations[] = 'transition-delay:' . absint( $settings['transitionDelay'] ) . 'ms;';
		}

		$easing = (string) ( $settings['transitionEasing'] ?? '' );

		if ( in_array( $easing, array( 'ease', 'ease-in', 'ease-out', 'ease-in-out', 'linear' ), true ) ) {
			$declarations[] = "transition-timing-function:{$easing};";
		}

		return implode( '', $declarations );
	}

	/**
	 * `order` and `z-index` for one part of a slide.
	 *
	 * The parts of a slide are laid out in a flex column, so their sequence is `order` rather
	 * than markup order — which is how the classic builder lets an author move the icon below
	 * the title, or a button above the body. `z-index` settles which part wins where they
	 * overlap.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed $value The element's stored content attributes.
	 *
	 * @return string The declarations, or an empty string when neither is set.
	 */
	protected static function placement_declarations( $value ): string {
		$placement    = (array) $value;
		$declarations = array();

		if ( isset( $placement['order'] ) && is_numeric( $placement['order'] ) ) {
			$declarations[] = 'order:' . (int) $placement['order'] . ';';
		}

		if ( isset( $placement['zIndex'] ) && is_numeric( $placement['zIndex'] ) ) {
			$declarations[] = 'z-index:' . (int) $placement['zIndex'] . ';';
		}

		return implode( '', $declarations );
	}

	/**
	 * A button's icon, or an image in its place.
	 *
	 * The classic builder lets a button show either, chosen by its icon type, and Divi 5 rendered
	 * only the icon — so the image, its width and its height had nothing to apply to. The slides
	 * themselves have always supported both; this is the same choice on the button.
	 *
	 * An icon is a font glyph and an image is a file, so they cannot share markup: the image
	 * carries its own class for sizing, and `et_pb_image_wrap` so Divi's own image handling
	 * applies.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $button The button's stored values.
	 *
	 * @return string The markup, or an empty string when neither is set.
	 */
	protected static function render_button_media( array $button ): string {
		$type = (string) ( $button['iconType'] ?? 'icon' );

		// The classic builder can keep the icon out of sight until the button is hovered. This
		// class is what the reveal rules hang on, and it goes on whichever of the two shapes is
		// rendered, so one pair of rules covers both.
		$reveal = 'on' === ( $button['iconOnHover'] ?? '' ) ? ' show-on-hover' : '';

		if ( 'image' === $type ) {
			$raw = $button['image'] ?? '';
			$src = static::resolve_upload_url( $raw );

			if ( '' === $src ) {
				return '';
			}

			$alt = is_array( $raw ) ? ( $raw['alt'] ?? $raw['titleText'] ?? '' ) : '';

			return sprintf(
				'<span class="squad-button-image-wrapper%3$s"><img src="%1$s" alt="%2$s" class="squad-button-image et_pb_image_wrap" /></span>',
				esc_url( $src ),
				esc_attr( $alt ),
				esc_attr( $reveal )
			);
		}

		if ( 'none' === $type ) {
			return '';
		}

		$char = static::resolve_icon( $button['icon'] ?? array() );

		return '' === $char
			? ''
			: sprintf(
				'<span class="et-pb-icon squad-button-icon%2$s">%1$s</span>',
				esc_html( $char ),
				esc_attr( $reveal )
			);
	}
	/**
	 * Render a single flip slide (front or back).
	 *
	 * @since 3.4.0
	 *
	 * @param string               $side    Slide side ('front' | 'back').
	 * @param array<string, mixed> $content Slide content values.
	 * @param array<string, mixed> $button  Slide button values.
	 *
	 * @return string
	 */
	private static function render_slide( string $side, array $content, array $button ): string {
		$icon_type = $content['iconType'] ?? 'none';
		$icon_html = '';

		$image_raw = $content['image'] ?? '';
		$image_src = self::resolve_upload_url( $image_raw );
		$image_alt = is_array( $image_raw ) ? ( $image_raw['alt'] ?? $image_raw['titleText'] ?? '' ) : ( $content['imageAlt'] ?? '' );

		if ( 'image' === $icon_type && '' !== $image_src ) {
			$icon_html = sprintf(
				'<div class="squad-icon-wrapper"><div class="slide-icon-element"><img src="%1$s" alt="%2$s" class="slide-icon-image slide-%3$s-icon-image et_pb_image_wrap" /></div></div>',
				esc_url( $image_src ),
				esc_attr( $image_alt ),
				esc_attr( $side )
			);
		} elseif ( 'text' === $icon_type && '' !== ( $content['iconText'] ?? '' ) ) {
			$icon_html = sprintf(
				'<div class="squad-icon-wrapper"><div class="slide-icon-element"><span class="slide-icon-text">%1$s</span></div></div>',
				wp_kses_post( $content['iconText'] )
			);
		} elseif ( 'icon' === $icon_type && '' !== ( $content['icon'] ?? '' ) ) {
			$icon_char = self::resolve_icon( $content['icon'] );
			if ( '' !== $icon_char ) {
				$icon_html = sprintf(
					'<div class="squad-icon-wrapper"><div class="slide-icon-element"><span class="et-pb-icon slide-icon">%1$s</span></div></div>',
					esc_html( $icon_char )
				);
			}
		}

		$elements = '';

		$allowed_tags = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'div' );

		if ( '' !== ( $content['title'] ?? '' ) ) {
			$title_tag = (string) ( $content['titleTag'] ?? 'h2' );
			$title_tag = in_array( $title_tag, $allowed_tags, true ) ? $title_tag : 'h2';

			$elements .= sprintf(
				'<div class="slide-element slide-%1$s-element slide-title-wrapper"><%2$s class="slide-title-text">%3$s</%2$s></div>',
				esc_attr( $side ),
				$title_tag,
				wp_kses_post( $content['title'] )
			);
		}
		if ( '' !== ( $content['subTitle'] ?? '' ) ) {
			$sub_title_tag = (string) ( $content['subTitleTag'] ?? 'h5' );
			$sub_title_tag = in_array( $sub_title_tag, $allowed_tags, true ) ? $sub_title_tag : 'h5';

			$elements .= sprintf(
				'<div class="slide-element slide-%1$s-element slide-subtitle-wrapper"><%2$s class="slide-sub-title-text">%3$s</%2$s></div>',
				esc_attr( $side ),
				$sub_title_tag,
				wp_kses_post( $content['subTitle'] )
			);
		}
		if ( '' !== ( $content['content'] ?? '' ) ) {
			$elements .= sprintf(
				'<div class="slide-element slide-%1$s-element slide-content-wrapper"><div class="slide-content-text">%2$s</div></div>',
				esc_attr( $side ),
				wp_kses_post( $content['content'] )
			);
		}
		if ( '' !== ( $button['text'] ?? '' ) ) {
			$btn_icon_html = self::render_button_media( $button );
			$target        = 'on' === ( $button['urlTarget'] ?? '' ) ? ' target="_blank" rel="noopener noreferrer"' : '';
			$elements     .= sprintf(
				'<div class="slide-element slide-%1$s-element slide-button-wrapper"><a class="squad-button" href="%2$s"%5$s>%3$s%4$s</a></div>',
				esc_attr( $side ),
				esc_url( $button['url'] ?? '#' ),
				wp_kses_post( $button['text'] ),
				$btn_icon_html,
				$target
			);
		}

		return sprintf(
			'<div class="flip-slide %1$s-slide et_pb_with_background"><div class="flip-slide-inner">%2$s<div class="flip-slide-container slide-%1$s-elements-container">%3$s</div></div></div>',
			esc_attr( $side ),
			$icon_html,
			$elements
		);
	}
}
