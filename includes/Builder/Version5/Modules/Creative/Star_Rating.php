<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Star Rating Module (Divi 5 / Block API).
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

use DiviSquad\Builder\Shared\Modules\Creative\Star_Rating\Star_Rating_Helper;
use DiviSquad\Builder\Version5\Abstracts\Module;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module as DiviModule;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use Throwable;
use WP_Block;
use function esc_attr;
use function esc_html;

/**
 * Star Rating Module class.
 *
 * @since 3.4.0
 */
class Star_Rating extends Module {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/star-rating/';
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
		$args['classnamesInstance']->add( 'disq_star_rating' );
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
								'disabledOn' => array(
									'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
								),
							),
						)
					),
					// Custom stars color (mirrors the D4 `.star-rating i:before` color).
					$elements->style(
						array(
							'attrName'   => 'content',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .star-rating, {$args['orderClass']} .star-rating i, {$args['orderClass']} .star-rating i:before",
											'attr'                => $attrs['content']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value = $params['attrValue'] ?? array();
												$color = $value['starsColor'] ?? '';

												return ( '' !== $color && '#f0ad4e' !== $color )
													? sprintf( 'color: %s;', self::sanitize_css_background( $color ) )
													: '';
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => $args['orderClass'],
											'attr'                => $attrs['content']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value     = (array) ( $params['attrValue'] ?? array() );
												$alignment = (string) ( $value['starAlignment'] ?? '' );

												return in_array( $alignment, array( 'left', 'center', 'right', 'justify' ), true )
													? 'text-align: ' . $alignment . ';'
													: '';
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .star-rating",
											'attr'                => $attrs['content']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value = (array) ( $params['attrValue'] ?? array() );
												$size  = self::sanitize_css_length( (string) ( $value['starsSize'] ?? '' ) );

												// The stars are glyphs, so their size is a font size.
												return '' !== $size ? 'font-size: ' . $size . ';' : '';
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											// Every star but the last, so the gap sits between them
											// rather than trailing after the row.
											'selector'            => "{$args['orderClass']} .star-rating i:not(:last-of-type)",
											'attr'                => $attrs['content']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value = (array) ( $params['attrValue'] ?? array() );
												$gap   = self::sanitize_css_length( (string) ( $value['starsGap'] ?? '' ) );

												return '' !== $gap ? 'margin-right: ' . $gap . ';' : '';
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .star-rating-title",
											'attr'                => $attrs['content']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												$value = (array) ( $params['attrValue'] ?? array() );
												$gap   = self::sanitize_css_length( (string) ( $value['titleGap'] ?? '' ) );

												if ( '' === $gap ) {
													return '';
												}

												/*
												 * The gap belongs on the side the stars are on, which is
												 * the opposite of where the title sits.
												 */
												$opposite = array(
													'left'   => 'right',
													'right'  => 'left',
													'top'    => 'bottom',
													'bottom' => 'top',
												);
												$position = (string) ( $value['titlePosition'] ?? 'left' );
												$side     = $opposite[ $position ] ?? 'right';

												return 'margin-' . $side . ': ' . $gap . ';';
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
	 * Generate html markup for the stars.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $args List of attributes.
	 *
	 * @return string
	 */
	public static function get_star_rating( array $args = array() ): string {
		return Star_Rating_Helper::get_star_rating( $args );
	}

	/**
	 * Wrap the rating in the schema.org Review markup search engines read.
	 *
	 * The product, its aggregate rating and the author are carried in hidden nodes rather
	 * than shown, because the visible rating is the review body — this is the shape Divi 4
	 * has always output, and matching it keeps a converted layout's structured data
	 * identical rather than merely similar.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $inner           Inner content values.
	 * @param string               $position_output The title and stars, already assembled.
	 * @param string               $display_type    `inline-block` or `block`.
	 * @param string               $title_position  Where the title sits relative to the stars.
	 * @param float                $rating          The rating value.
	 *
	 * @return string
	 */
	protected static function squad_render_schema_wrapper( array $inner, string $position_output, string $display_type, string $title_position, float $rating ): string {
		return sprintf(
			'<div itemscope itemtype="https://schema.org/Review" class="star-rating-wrapper d-type-%2$s star-title-position-%3$s">
				<div style="display:none" itemprop="itemReviewed" itemscope itemtype="https://schema.org/Product">
					<span itemprop="name">%5$s</span>
					<span itemprop="aggregateRating" itemscope itemtype="https://schema.org/AggregateRating">
						<span itemprop="ratingValue">%7$s</span>
						<span itemprop="ratingCount">%6$s</span>
					</span>
				</div>
				%1$s
				<span style="display:none" itemprop="author" itemscope itemtype="https://schema.org/Person">
					<span itemprop="name">%4$s</span>
				</span>
			</div>',
			$position_output,
			esc_attr( $display_type ),
			esc_attr( $title_position ),
			esc_html( (string) ( $inner['schemaAuthor'] ?? '' ) ),
			esc_html( (string) ( $inner['schemaProductName'] ?? '' ) ),
			esc_html( (string) ( $inner['schemaNumOfRating'] ?? '' ) ),
			esc_html( (string) $rating )
		);
	}

	/**
	 * Render callback for the Star Rating module.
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

			$rating_scale   = (int) ( $inner['ratingScale'] ?? 5 );
			$rating         = (float) ( $inner['rating'] ?? 5 );
			$title          = $inner['title'] ?? '';
			$title_position = $inner['titlePosition'] ?? 'left';
			$show_number    = $inner['showNumber'] ?? 'off';

			// Clamp the rating to the chosen scale.
			if ( $rating > $rating_scale ) {
				$rating = (float) $rating_scale;
			}

			// Determine display type from the title position.
			$display_type = ( 'top' === $title_position || 'bottom' === $title_position ) ? 'block' : 'inline-block';

			$schema_enabled = 'on' === (string) ( $inner['schemaMarkup'] ?? 'off' );

			// Collect rating title markup.
			$title_html = '';
			if ( '' !== $title ) {
				$allowed_tags = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'div' );
				$title_tag    = (string) ( $inner['textElementTag'] ?? 'h2' );
				$title_tag    = in_array( $title_tag, $allowed_tags, true ) ? $title_tag : 'h2';

				$title_html = sprintf(
					'<%1$s class="star-rating-title et_pb_module_header"><span%3$s>%2$s</span></%1$s>',
					$title_tag,
					esc_html( $title ),
					// Static microdata attribute: escaping it would encode the quotes and
					// break the itemprop for schema.org consumers.
					$schema_enabled ? ' itemprop="name"' : ''
				);
			}

			// Collect stars markup.
			$stars_output = self::get_star_rating(
				array(
					'rating_scale'        => $rating_scale,
					'rating'              => $rating,
					'show_number'         => $show_number,
					'stars_schema_markup' => $schema_enabled ? 'on' : 'off',
				)
			);

			$title_before = ( 'left' === $title_position || 'top' === $title_position );

			$position_output = sprintf(
				'%1$s<div class="star-rating"%6$s title="%2$s/%3$s">%4$s</div>%5$s',
				$title_before ? $title_html : '',
				esc_attr( (string) $rating ),
				esc_attr( (string) $rating_scale ),
				$stars_output,
				$title_before ? '' : $title_html,
				$schema_enabled ? ' itemprop="reviewRating" itemscope itemtype="https://schema.org/Rating"' : ''
			);

			$html = $schema_enabled
				? self::squad_render_schema_wrapper( $inner, $position_output, $display_type, $title_position, $rating )
				: sprintf(
					'<div class="star-rating-wrapper d-type-%2$s star-title-position-%3$s">%1$s</div>',
					$position_output,
					esc_attr( $display_type ),
					esc_attr( $title_position )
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
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Star Rating module' );

			return '';
		}
	}
}
