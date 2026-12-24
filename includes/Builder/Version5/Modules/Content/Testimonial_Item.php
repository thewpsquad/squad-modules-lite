<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Testimonial Item (child) Module (Divi 5 / Block API).
 *
 * A single testimonial card with schema.org Review markup.
 *
 * @since   4.2.0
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

use DiviSquad\Builder\Version5\Abstracts\Module;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module as DiviModule;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use ET\Builder\Packages\StyleLibrary\Utils\StyleDeclarations;
use Throwable;
use WP_Block;
use function esc_attr;
use function esc_html;
use function esc_url;
use function in_array;
use function is_array;
use function max;
use function min;
use function wp_kses_post;
use function wpautop;

/**
 * Testimonial Item (child) module class.
 *
 * @since 4.2.0
 */
class Testimonial_Item extends Module {

	/**
	 * Relative path to the generated Testimonial Item module.json metadata folder.
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/testimonial-item/';
	}

	/**
	 * Add CSS classnames to the module wrapper.
	 *
	 * @param array<string, mixed> $args Classnames arguments provided by Divi.
	 *
	 * @return void
	 */
	public static function module_classnames( array $args ): void {
		$args['classnamesInstance']->add( 'squad-testimonial-item' );
		$args['classnamesInstance']->add(
			ElementClassnames::classnames(
				array( 'attrs' => $args['attrs']['module']['decoration'] ?? array() )
			)
		);
	}

	/**
	 * Register the module's script data.
	 *
	 * @param array<string, mixed> $args Script data arguments provided by Divi.
	 *
	 * @return void
	 */
	public static function module_script_data( array $args ): void {
		$args['elements']->script_data( array( 'attrName' => 'module' ) );
	}

	/**
	 * Register the module's styles.
	 *
	 * @param array<string, mixed> $args Style arguments provided by Divi.
	 *
	 * @return void
	 */
	public static function module_styles( array $args ): void {
		$attrs       = $args['attrs'] ?? array();
		$elements    = $args['elements'];
		$settings    = $args['settings'] ?? array();
		$order_class = (string) ( $args['orderClass'] ?? '' );
		$item_attr   = $attrs['testimonial']['innerContent'] ?? array();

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
								// Per-instance star colour, scoped to the module order
								// class via Divi's native style pipeline (no inline
								// <style>, no bespoke uid class).
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$order_class} .squad-testimonial .squad-testimonial__star.is-filled",
											'attr'                => $item_attr,
											'declarationFunction' => array( self::class, 'star_color_style_declaration' ),
										),
									),
								),
							),
						)
					),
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
	 * Filled-star colour declaration (star color).
	 *
	 * @since 4.2.0
	 *
	 * @param array<string, mixed> $params Declaration params supplied by Divi.
	 *
	 * @return string
	 */
	public static function star_color_style_declaration( array $params ): string {
		$value = $params['attrValue'] ?? array();
		if ( ! is_array( $value ) ) {
			return '';
		}

		$star_color = self::sanitize_css_background( (string) ( $value['starColor'] ?? '#FFB400' ) );
		if ( '' === $star_color ) {
			return '';
		}

		$declarations = new StyleDeclarations(
			array(
				'returnType' => 'string',
				'important' => false,
			)
		);
		$declarations->add( 'color', $star_color );

		$out = $declarations->value();

		return is_string( $out ) ? $out : '';
	}

	/**
	 * Render the Testimonial card on the frontend.
	 *
	 * @param array<string, mixed> $attrs    Block attributes.
	 * @param string               $content  Inner content (unused).
	 * @param WP_Block             $block    Parsed block instance.
	 * @param ModuleElements       $elements ModuleElements instance.
	 *
	 * @return string Rendered HTML.
	 */
	public static function render_callback( array $attrs, string $content, WP_Block $block, $elements ): string {
		try {
			$item = $attrs['testimonial']['innerContent']['desktop']['value'] ?? array();

			$quote     = (string) ( $item['content'] ?? '' );
			$author    = (string) ( $item['author'] ?? '' );
			$role      = (string) ( $item['role'] ?? '' );
			$company   = (string) ( $item['company'] ?? '' );
			$avatar    = self::resolve_upload_url( $item['avatar'] ?? '' );
			$alignment = (string) ( $item['alignment'] ?? 'left' );
			$alignment = in_array( $alignment, array( 'left', 'center', 'right' ), true ) ? $alignment : 'left';

			$rating_html = '';
			if ( 'off' !== ( $item['useRating'] ?? 'on' ) ) {
				$rating_html = self::render_rating( max( 0, min( 5, (int) ( $item['rating'] ?? 5 ) ) ) );
			}

			$quote_html = '' !== $quote ? sprintf( '<div class="squad-testimonial__content" itemprop="reviewBody">%s</div>', wpautop( wp_kses_post( $quote ) ) ) : '';

			$avatar_html = '' !== $avatar ? sprintf(
				'<div class="squad-testimonial__avatar"><img src="%1$s" alt="%2$s" itemprop="image" loading="lazy" /></div>',
				esc_url( $avatar ),
				esc_attr( $author )
			) : '';

			if ( '' !== $company ) {
				$role_text = '' !== $role
					? sprintf( '%1$s, <span itemprop="worksFor">%2$s</span>', esc_html( $role ), esc_html( $company ) )
					: sprintf( '<span itemprop="worksFor">%s</span>', esc_html( $company ) );
			} else {
				$role_text = esc_html( $role );
			}

			$name_html = '' !== $author ? sprintf( '<span class="squad-testimonial__name" itemprop="name">%s</span>', esc_html( $author ) ) : '';
			$role_html = '' !== $role_text ? sprintf( '<span class="squad-testimonial__role">%s</span>', $role_text ) : '';

			$author_block = ( '' !== $avatar_html || '' !== $name_html || '' !== $role_html )
				? sprintf(
					'<div class="squad-testimonial__author">%1$s<div class="squad-testimonial__meta" itemprop="author" itemscope itemtype="https://schema.org/Person">%2$s%3$s</div></div>',
					$avatar_html,
					$name_html,
					$role_html
				)
				: '';

			$style_components = $elements instanceof ModuleElements
				? (string) $elements->style_components( array( 'attrName' => 'module' ) )
				: '';

			$card_html = sprintf(
				'<div class="squad-testimonial squad-testimonial--align-%1$s" itemscope itemtype="https://schema.org/Review">%2$s%3$s%4$s</div>',
				esc_attr( $alignment ),
				$rating_html,
				$quote_html,
				$author_block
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
					'classnamesFunction'  => array( static::class, 'module_classnames' ),
					'stylesComponent'     => array( static::class, 'module_styles' ),
					'scriptDataComponent' => array( static::class, 'module_script_data' ),
					'children'            => $style_components . $card_html,
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Testimonial Item module' );

			return '';
		}
	}

	/**
	 * Build the star-rating markup with schema.org Rating.
	 *
	 * @since 4.2.0
	 *
	 * @param int $rating Star count (0–5).
	 *
	 * @return string
	 */
	protected static function render_rating( int $rating ): string {
		$stars = '';
		for ( $i = 1; $i <= 5; $i++ ) {
			$stars .= sprintf(
				'<span class="squad-testimonial__star%s" aria-hidden="true">%s</span>',
				$i <= $rating ? ' is-filled' : '',
				$i <= $rating ? '★' : '☆'
			);
		}

		return sprintf(
			'<div class="squad-testimonial__rating" itemprop="reviewRating" itemscope itemtype="https://schema.org/Rating"><meta itemprop="ratingValue" content="%1$d" /><meta itemprop="bestRating" content="5" />%2$s</div>',
			$rating,
			$stars
		);
	}
}
