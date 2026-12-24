<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Post Element (Post Grid Child) Module (Divi 5 / Block API).
 *
 * Native Divi 5 child module for {@see Post_Grid}. A Post Element does not render directly:
 * it is a per-post template. Its render callback emits a base64-encoded configuration marker
 * (`<!--squad-pg-element:…-->`) inside its module wrapper; the parent Post Grid replaces that
 * marker, once per queried post, with the rendered element for that post's data.
 *
 * @since   3.4.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Version5\Modules\Dynamic_Content;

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
use function wp_json_encode;

/**
 * Post Element module class.
 *
 * @since 3.4.0
 */
class Post_Grid_Child extends Module {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/post-grid-child/';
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
		$args['classnamesInstance']->add( 'disq_post_grid_child' );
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
								'advancedStyles' => self::squad_element_styles( $args, $attrs ),
							),
						)
					),
					$elements->style( array( 'attrName' => 'elementText' ) ),
					$elements->style( array( 'attrName' => 'elementsWrapper' ) ),
					$elements->style( array( 'attrName' => 'elementBox' ) ),
					$elements->style( array( 'attrName' => 'elementIconWrapper' ) ),
					$elements->style( array( 'attrName' => 'titleIconWrapper' ) ),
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
	 * The element and icon rules the classic builder exposes for one post element.
	 *
	 * The parent draws the markup but each element keeps its own module wrapper, so these
	 * selectors are scoped to this child's order class and reach only its own element.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $args  Style arguments, for the order class.
	 * @param array<string, mixed> $attrs Block attributes.
	 *
	 * @return array<int, array<string, mixed>> Advanced style definitions.
	 */
	protected static function squad_element_styles( array $args, array $attrs ): array {
		$order_class = (string) ( $args['orderClass'] ?? '' );
		$attr        = $attrs['element']['innerContent'] ?? array();
		$icon        = "{$order_class} .squad-element-icon-wrapper";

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
				"{$order_class} .squad-post-element",
				static function ( array $value ): string {
					$alignment = (string) ( $value['elementTextOrientation'] ?? '' );

					return in_array( $alignment, array( 'left', 'center', 'right', 'justify' ), true )
						? 'text-align: ' . $alignment . ';'
						: '';
				}
			),
			$rule(
				// Divi 4 names the featured-image element `image` and Divi 5 names it
				// `featured_image`, so a layout converted from either has to match.
				"{$order_class} .squad-post-element__image, {$order_class} .squad-post-element__image img, {$order_class} .squad-post-element__featured_image, {$order_class} .squad-post-element__featured_image img",
				static function ( array $value ): string {
					return 'on' === (string) ( $value['elementImageFullwidth'] ?? 'off' ) ? 'width: 100%;' : '';
				}
			),
			$rule(
				"{$icon} .icon-element",
				static function ( array $value ): string {
					$background = self::sanitize_css_background( (string) ( $value['elementIconBackgroundColor'] ?? '' ) );

					return '' !== $background ? 'background-color: ' . $background . ';' : '';
				}
			),
			$rule(
				"{$icon} .squad-element-icon",
				static function ( array $value ): string {
					$declarations = '';

					$color = self::sanitize_css_background( (string) ( $value['elementIconColor'] ?? '' ) );
					if ( '' !== $color ) {
						$declarations .= 'color: ' . $color . ';';
					}

					$size = self::sanitize_css_length( (string) ( $value['elementIconSize'] ?? '' ) );
					if ( '' !== $size ) {
						$declarations .= 'font-size: ' . $size . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$icon} .squad-element-icon-image",
				static function ( array $value ): string {
					$declarations = '';

					$width = self::sanitize_css_length( (string) ( $value['elementImageWidth'] ?? '' ) );
					if ( '' !== $width ) {
						$declarations .= 'width: ' . $width . ';';
					}

					$height = self::sanitize_css_length( (string) ( $value['elementImageHeight'] ?? '' ) );
					if ( '' !== $height ) {
						$declarations .= 'height: ' . $height . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$order_class} .squad-post-element",
				static function ( array $value ): string {
					$declarations = '';

					// The icon and the body sit in one flex row, so the gap and both
					// alignments belong to the element rather than to the icon.
					$gap = self::sanitize_css_length( (string) ( $value['elementIconTextGap'] ?? '' ) );
					if ( '' !== $gap ) {
						$declarations .= 'gap: ' . $gap . ';';
					}

					$horizontal = (string) ( $value['elementIconHorizontalAlignment'] ?? '' );
					if ( in_array( $horizontal, array( 'left', 'center', 'right' ), true ) ) {
						$map           = array(
							'left'   => 'flex-start',
							'center' => 'center',
							'right'  => 'flex-end',
						);
						$declarations .= 'justify-content: ' . $map[ $horizontal ] . ';';
					}

					$vertical = (string) ( $value['elementIconVerticalAlignment'] ?? '' );
					if ( in_array( $vertical, array( 'flex-start', 'center', 'flex-end' ), true ) ) {
						$declarations .= 'align-items: ' . $vertical . ';';
					}

					return $declarations;
				}
			),
			$rule(
				"{$order_class} .squad-element-title-icon",
				static function ( array $value ): string {
					$declarations = '';

					$color = self::sanitize_css_background( (string) ( $value['elementTitleIconColor'] ?? '' ) );
					if ( '' !== $color ) {
						$declarations .= 'color: ' . $color . ';';
					}

					$size = self::sanitize_css_length( (string) ( $value['elementTitleIconSize'] ?? '' ) );
					if ( '' !== $size ) {
						$declarations .= 'font-size: ' . $size . ';';
					}

					return $declarations;
				}
			),
		);
	}

	/**
	 * Render callback for a Post Element.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $attrs    Block attributes.
	 * @param string               $content  Inner content.
	 * @param WP_Block             $block    Parsed block instance.
	 * @param ModuleElements       $elements ModuleElements instance.
	 *
	 * @return string Rendered HTML (the per-post config marker, wrapped by the module).
	 */
	public static function render_callback( array $attrs, string $content, WP_Block $block, $elements ): string {
		try {
			$inner = $attrs['element']['innerContent']['desktop']['value'] ?? array();

			$config = array(
				'element'                   => $inner['element'] ?? 'none',
				'elementTitleTag'           => $inner['elementTitleTag'] ?? 'span',
				'linkToPost'                => $inner['linkToPost'] ?? 'off',
				'elementExcerpt'            => $inner['elementExcerpt'] ?? 'off',
				'elementContentLength'      => $inner['elementContentLength'] ?? 'off',
				'elementContentLengthValue' => $inner['elementContentLengthValue'] ?? '20',
				'elementAuthorNameType'     => $inner['elementAuthorNameType'] ?? 'nickname',
				'linkToAuthor'              => $inner['linkToAuthor'] ?? 'off',
				'elementDateType'           => $inner['elementDateType'] ?? 'publish',
				'elementDateFormat'         => $inner['elementDateFormat'] ?? '',
				'elementReadMoreText'       => $inner['elementReadMoreText'] ?? '',
				'linkToCategories'          => $inner['linkToCategories'] ?? 'off',
				'linkToTags'                => $inner['linkToTags'] ?? 'off',
				'linkToGravatar'            => $inner['linkToGravatar'] ?? 'off',
				'elementCustomText'         => $inner['elementCustomText'] ?? '',
				'elementCategoriesSepa'     => $inner['elementCategoriesSepa'] ?? '',
				'elementTagsSepa'           => $inner['elementTagsSepa'] ?? '',
				'elementIcon'               => $inner['elementIcon'] ?? '',
				'elementIconPlacement'      => $inner['elementIconPlacement'] ?? 'left',
				'elementGravatarSize'       => $inner['elementGravatarSize'] ?? '40',
				'elementCommentBefore'      => $inner['elementCommentBefore'] ?? '',
				'elementCommentAfter'       => $inner['elementCommentAfter'] ?? '',
				'elementCustomFieldName'    => $inner['elementCustomFieldName'] ?? '',
				'elementCustomFieldBefore'  => $inner['elementCustomFieldBefore'] ?? '',
				'elementCustomFieldAfter'   => $inner['elementCustomFieldAfter'] ?? '',
				'elementAcfName'            => $inner['elementAcfName'] ?? '',
				'elementAcfBefore'          => $inner['elementAcfBefore'] ?? '',
				'elementAcfAfter'           => $inner['elementAcfAfter'] ?? '',

				/*
				 * The parent draws the markup from this config, so anything that changes what
				 * is drawn — rather than only how it looks — has to travel in it.
				 */
				'elementIconType'           => $inner['elementIconType'] ?? 'icon',
				'elementImage'              => $inner['elementImage'] ?? '',
				'elementImageAlt'           => $inner['elementImageAlt'] ?? '',
				'elementIconText'           => $inner['elementIconText'] ?? '',
				'elementIconOnHover'        => $inner['elementIconOnHover'] ?? 'off',
				'elementIconHoverMoveIcon'  => $inner['elementIconHoverMoveIcon'] ?? 'off',
				'elementTitleIconEnable'    => $inner['elementTitleIconEnable'] ?? 'off',
				'elementTitleIcon'          => $inner['elementTitleIcon'] ?? '',
				'elementTitleIconShowOnHover' => $inner['elementTitleIconShowOnHover'] ?? 'off',
				'elementImageFullwidth'     => $inner['elementImageFullwidth'] ?? 'off',
				'elementOutside'            => $inner['elementOutside'] ?? 'off',
			);

			$marker = sprintf(
				'<!--squad-pg-element:%s-->',
				base64_encode( (string) wp_json_encode( $config ) )
			);

			$style_components = $elements instanceof ModuleElements
				? $elements->style_components( array( 'attrName' => 'module' ) )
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
					'children'            => $style_components . $marker,
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Post Element module' );

			return '';
		}
	}
}
