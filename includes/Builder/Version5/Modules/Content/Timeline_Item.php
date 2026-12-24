<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Timeline Item (child) Module (Divi 5 / Block API).
 *
 * Native Divi 5 child module for Timeline. Renders the marker + card inner
 * markup via the shared Timeline helper; the outer DiviModule::render wrapper
 * receives `disq_timeline_item` and `squad-timeline__item` via
 * module_classnames(), so the wrapper itself becomes the timeline item node.
 *
 * @since   4.3.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Version5\Modules\Content;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

if ( ! class_exists( 'ET\Builder\Packages\Module\Module' ) ) {
	return;
}

use DiviSquad\Builder\Shared\Modules\Content\Timeline\Timeline_Helper;
use DiviSquad\Builder\Version5\Abstracts\Module;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module as DiviModule;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use Throwable;
use WP_Block;

/**
 * Timeline Item (child) module class.
 *
 * @since 4.3.0
 */
class Timeline_Item extends Module {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 4.3.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/timeline-item/';
	}

	/**
	 * Add the module classnames.
	 *
	 * Adds `disq_timeline_item` and `squad-timeline__item` so the
	 * DiviModule::render outer wrapper becomes the timeline item node directly.
	 *
	 * @since 4.3.0
	 *
	 * @param array<string, mixed> $args Classnames arguments.
	 *
	 * @return void
	 */
	public static function module_classnames( array $args ): void {
		$args['classnamesInstance']->add( 'disq_timeline_item' );
		$args['classnamesInstance']->add( 'squad-timeline__item' );
		$args['classnamesInstance']->add(
			ElementClassnames::classnames(
				array( 'attrs' => $args['attrs']['module']['decoration'] ?? array() )
			)
		);
	}

	/**
	 * Assign the module's frontend script data.
	 *
	 * @since 4.3.0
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
	 * @since 4.3.0
	 *
	 * @param array<string, mixed> $args Style arguments.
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
					 * Every other design group this module declares. Read from the registered
					 * block rather than restated here, so the fields in the panel and the CSS
					 * on the page cannot drift apart again.
					 */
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
	 * Render callback for the Timeline Item (child) module.
	 *
	 * @since 4.3.0
	 *
	 * @param array<string, mixed> $attrs    Block attributes.
	 * @param string               $content  Inner content (unused).
	 * @param WP_Block             $block    Parsed block instance.
	 * @param object               $elements ModuleElements instance.
	 *
	 * @return string Rendered HTML.
	 */
	public static function render_callback( array $attrs, string $content, WP_Block $block, $elements ): string {
		try {
			$item_data = $attrs['slideItem']['innerContent']['desktop']['value'] ?? array();

			$item = array(
				'title'      => (string) ( $item_data['title'] ?? '' ),
				'date'       => (string) ( $item_data['dateLabel'] ?? '' ),
				'content'    => (string) ( $item_data['content'] ?? '' ),
				'markerType' => (string) ( $item_data['markerType'] ?? 'dot' ),
				'icon'       => self::resolve_icon( $item_data['icon'] ?? array() ),
				'image'      => self::resolve_upload_url( $item_data['image'] ?? '' ),
				'imageAlt'   => (string) ( $item_data['imageAlt'] ?? '' ),
				'number'     => (string) ( $item_data['markerNumber'] ?? '' ),
				'link'       => (string) ( $item_data['itemLink'] ?? '' ),
				'target'     => (string) ( $item_data['itemLinkTarget'] ?? '_self' ),
			);

			$item_html = Timeline_Helper::build_item_inner( $item );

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
					'children'            => $style_components . $item_html,
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Timeline Item module' );

			return '';
		}
	}
}
