<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Post Grid Module (Divi 5 / Block API).
 *
 * Native Divi 5 implementation of the Post Grid module. Queries posts server-side and, for
 * each post, renders the nested "Post Element" (Post_Grid_Child) modules with that post's
 * data — mirroring the Divi 4 module's grid output (`ul.squad-post-container > li.post`).
 *
 * Each child emits a base64 config marker (`<!--squad-pg-element:…-->`) from its render
 * callback; this parent replaces every marker, per post, with the rendered element.
 *
 * Phase 1: query (post type / category / tag / order / count / offset / sticky), the grid
 * wrapper, and the common elements. Pagination, load-more (AJAX), and the advanced elements
 * (gravatar, custom field, ACF, custom icon) are handled in a later phase.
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

use DiviSquad\Builder\Utils\Elements\Custom_Fields\Collection_Interface;
use DiviSquad\Builder\Version5\Abstracts\Module;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module as DiviModule;
use ET\Builder\Packages\Module\Options\Css\CssStyle;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use Throwable;
use WP_Block;
use DiviSquad\Builder\Shared\Modules\Dynamic_Content\Post_Term_Filter;
use WP_Post;
use WP_Query;
use WP_Term;
use WP_User;
use function absint;
use function add_query_arg;
use function esc_attr;
use function esc_html;
use function esc_html__;
use function esc_url;
use function esc_url_raw;
use function get_author_posts_url;
use function get_avatar;
use function get_category_link;
use function get_comments_number;
use function get_permalink;
use function get_post_class;
use function get_queried_object;
use function get_query_var;
use function get_search_query;
use function get_tag_link;
use function get_the_post_thumbnail;
use function get_userdata;
use function is_archive;
use function is_author;
use function is_date;
use function is_search;
use function is_singular;
use function is_wp_error;
use function number_format_i18n;
use function paginate_links;
use function sanitize_key;
use function wp_date;
use function wp_enqueue_script;
use function wp_get_post_categories;
use function wp_get_post_tags;
use function wp_json_encode;
use function wp_kses_post;
use function wp_reset_postdata;
use function wp_strip_all_tags;

/**
 * Post Grid module class.
 *
 * @since 3.4.0
 */
class Post_Grid extends Module {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/post-grid/';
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
		// Mirror the Divi 4 wrapper class so the shared frontend load-more script can target the module.
		$args['classnamesInstance']->add( 'disq_post_grid' );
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
					$elements->style( array( 'attrName' => 'postItem' ) ),
					$elements->style( array( 'attrName' => 'postElements' ) ),
					$elements->style( array( 'attrName' => 'postElement' ) ),
					$elements->style( array( 'attrName' => 'paginationWrapper' ) ),
					$elements->style( array( 'attrName' => 'paginationItem' ) ),
					$elements->style( array( 'attrName' => 'paginationActiveItem' ) ),
					$elements->style( array( 'attrName' => 'paginationIcon' ) ),
					$elements->style(
						array(
							'attrName'   => 'loadMoreButton',
							'styleProps' => array(
								'advancedStyles' => array(
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-load-more-button",
											'attr'                => $attrs['query']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_load_more_declarations( $params['attrValue'] ?? array(), 'button' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-load-more-button .squad-button-icon",
											'attr'                => $attrs['query']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_load_more_declarations( $params['attrValue'] ?? array(), 'icon' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-load-more-button .squad-button-image",
											'attr'                => $attrs['query']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_load_more_declarations( $params['attrValue'] ?? array(), 'image' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-load-more-button-wrapper",
											'attr'                => $attrs['query']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_load_more_declarations( $params['attrValue'] ?? array(), 'wrapper' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-load-more-button .spinner",
											'attr'                => $attrs['query']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_load_more_declarations( $params['attrValue'] ?? array(), 'spinner' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											// The icon at rest, held out of the layout so the
											// button is no wider while it is hidden.
											'selector'            => "{$args['orderClass']} .squad-load-more-button .show-on-hover",
											'attr'                => $attrs['query']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_load_more_declarations( $params['attrValue'] ?? array(), 'reveal' );
											},
										),
									),
									array(
										'componentName' => 'divi/common',
										'props'         => array(
											'selector'            => "{$args['orderClass']} .squad-load-more-button:hover .show-on-hover",
											'attr'                => $attrs['query']['innerContent'] ?? array(),
											'declarationFunction' => static function ( $params ) {
												return self::squad_load_more_declarations( $params['attrValue'] ?? array(), 'revealHover' );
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

					/*
					 * Any design group a subclass declares on top of these.
					 *
					 * This module's own metadata declares exactly the groups listed above, so for
					 * Post Grid itself this adds nothing. It is here for what extends it: the
					 * premium CPT Grid, Related Posts and Search Results inherit this method and
					 * add groups of their own — a search result's heading and its marked term,
					 * among others — and those had no CSS on the published page at all, because
					 * a list written out here cannot know about them.
					 *
					 * `squad_get_group_styles()` reads the registered block, and `static::`
					 * resolves to whichever module is rendering, so each one gets its own.
					 */
					...static::squad_get_group_styles(
						$elements,
						array(
							'module',
							'postItem',
							'postElements',
							'postElement',
							'paginationWrapper',
							'paginationItem',
							'paginationActiveItem',
							'paginationIcon',
							'loadMoreButton',
						)
					),
				),
			)
		);
	}

	/**
	 * The post and pagination rules the classic builder exposes.
	 *
	 * Divi's decoration groups cover the module box and the seven spacing groups cover the
	 * posts and the pagination parts; what is left is how the text inside a post is
	 * aligned, and how the pagination row spaces and colours itself.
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
		$attr        = $attrs['query']['innerContent'] ?? array();
		$pagination  = "{$order_class} .squad-pagination";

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
				"{$order_class} .squad-post-container .post",
				static function ( array $value ): string {
					$alignment = (string) ( $value['postTextOrientation'] ?? '' );

					return in_array( $alignment, array( 'left', 'center', 'right', 'justify' ), true )
						? 'text-align: ' . $alignment . ';'
						: '';
				}
			),
			$rule(
				// The row and the number list both space their children, so the gap has to
				// reach each of them for the links to sit evenly however pagination is shown.
				"{$pagination}, {$pagination} .pagination-numbers",
				static function ( array $value ): string {
					$declarations = '';

					$gap = self::sanitize_css_length( (string) ( $value['paginationElementsGap'] ?? '' ) );
					if ( '' !== $gap ) {
						$declarations .= 'gap: ' . $gap . ';';
					}

					return $declarations;
				}
			),
			$rule(
				$pagination,
				static function ( array $value ): string {
					$alignment = (string) ( $value['paginationHorizontalAlignment'] ?? '' );

					return in_array( $alignment, array( 'flex-start', 'center', 'flex-end' ), true )
						? 'justify-content: ' . $alignment . ';'
						: '';
				}
			),
			$rule(
				"{$pagination} .pagination-entries",
				static function ( array $value ): string {
					$gap = self::sanitize_css_length( (string) ( $value['paginationIconTextGap'] ?? '' ) );

					return '' !== $gap ? 'gap: ' . $gap . ';' : '';
				}
			),
			$rule(
				"{$pagination} .pagination-entries span.et-pb-icon",
				static function ( array $value ): string {
					$declarations = '';

					$color = self::sanitize_css_background( (string) ( $value['paginationIconColor'] ?? '' ) );
					if ( '' !== $color ) {
						$declarations .= 'color: ' . $color . ';';
					}

					$size = self::sanitize_css_length( (string) ( $value['paginationIconSize'] ?? '' ) );
					if ( '' !== $size ) {
						$declarations .= 'font-size: ' . $size . ';';
					}

					return $declarations;
				}
			),
		);
	}

	/**
	 * Render callback for the Post Grid module.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $attrs                 Block attributes.
	 * @param string               $child_modules_content Rendered child (Post Element) content with config markers.
	 * @param WP_Block             $block                 Parsed block instance.
	 * @param object               $elements              ModuleElements instance.
	 *
	 * @return string Rendered HTML.
	 */
	public static function render_callback( array $attrs, string $child_modules_content, WP_Block $block, $elements ): string {
		try {
			if ( '' === trim( $child_modules_content ) ) {
				return self::render_notice( esc_html__( 'Add at least one Post Element to display.', 'squad-modules-for-divi' ) );
			}

			$inner = $attrs['query']['innerContent']['desktop']['value'] ?? array();
			$query = new WP_Query( self::build_query_args( $inner ) );

			if ( ! $query->have_posts() ) {
				wp_reset_postdata();

				return self::render_notice( esc_html__( 'No posts found.', 'squad-modules-for-divi' ) );
			}

			$items = self::render_post_items( $child_modules_content, $query );
			wp_reset_postdata();

			$grid_html = static::render_grid( $inner, $query, $items, $child_modules_content );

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
					'children'            => $style_components . $grid_html,
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to render Divi 5 Post Grid module' );

			return '';
		}
	}

	/**
	 * Build the WP_Query arguments from the query settings.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $inner Query inner-content values.
	 *
	 * @return array<string, mixed>
	 */
	public static function build_query_args( array $inner ): array {
		$args = array(
			'post_status'    => array( 'publish' ),
			'perm'           => array( 'readable' ),
			'posts_per_page' => absint( $inner['listPostCount'] ?? 10 ),
			'orderby'        => sanitize_key( $inner['listPostOrderBy'] ?? 'date' ),
			'order'          => 'ASC' === strtoupper( (string) ( $inner['listPostOrder'] ?? 'DESC' ) ) ? 'ASC' : 'DESC',
		);

		if ( 'on' === ( $inner['listInheritCurrentLoop'] ?? 'off' ) ) {
			$args = self::add_current_loop_args( $args );
		} else {
			$args = Post_Term_Filter::apply(
				$args,
				sanitize_key( $inner['listPostDisplayBy'] ?? 'recent' ),
				sanitize_text_field( (string) ( $inner['listPostIncludeCategories'] ?? '' ) ),
				sanitize_text_field( (string) ( $inner['listPostIncludeTags'] ?? '' ) )
			);
		}

		$exclude = array_filter( array_map( 'absint', explode( ',', (string) ( $inner['listPostExclude'] ?? '' ) ) ), static fn( int $id ): bool => $id > 0 );
		if ( count( $exclude ) > 0 ) {
			$args['post__not_in'] = isset( $args['post__not_in'] ) ? array_merge( (array) $args['post__not_in'], $exclude ) : $exclude;
		}

		$offset = absint( $inner['listPostOffset'] ?? 0 );
		if ( $offset > 0 ) {
			$args['offset'] = $offset;
		}

		// Pagination: respect the current page when numbered pagination is enabled.
		if ( 'on' === ( $inner['paginationEnable'] ?? 'off' ) ) {
			$paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
			if ( $paged > 1 ) {
				$args['paged'] = $paged;
				unset( $args['offset'] );
			}
		}

		if ( 'on' === ( $inner['listPostIgnoreSticky'] ?? 'off' ) ) {
			$args['ignore_sticky_posts'] = true;
		}

		/** This filter is documented in includes/Builder/Version4/Modules/Post_Grid.php */
		return (array) apply_filters( 'divi_squad_build_post_query_args', $args, $inner, '' );
	}

	/**
	 * Inherit the current page's query context (related posts, author / term / search / date).
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $args Existing query arguments.
	 *
	 * @return array<string, mixed>
	 */
	protected static function add_current_loop_args( array $args ): array {
		$queried = get_queried_object();

		if ( $queried instanceof WP_Post && is_singular() ) {
			$categories = wp_get_post_categories( $queried->ID, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $categories ) && count( $categories ) > 0 ) {
				$args['category__in'] = $categories;
			}

			$tags = wp_get_post_tags( $queried->ID, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $tags ) && count( $tags ) > 0 ) {
				$args['tag__in'] = $tags;
			}

			$args['post__not_in'] = array( $queried->ID );
			$args['author']       = $queried->post_author;
		} elseif ( $queried instanceof WP_User && is_author() ) {
			$args['author'] = $queried->ID;
		} elseif ( $queried instanceof WP_Term && is_archive() ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
										array(
											'taxonomy' => $queried->taxonomy,
											'field'    => 'term_id',
											'terms'    => $queried->term_id,
										),
			);
		} elseif ( is_search() ) {
			$args['s'] = get_search_query();
		} elseif ( is_date() ) {
			foreach ( array( 'year', 'monthnum', 'w', 'day', 'hour', 'minute', 'second' ) as $key ) {
				$value = get_query_var( $key );
				if ( '' !== $value ) {
					$args[ $key ] = $value;
				}
			}
		}

		return $args;
	}

	/**
	 * Render the grid `<li>` items by replacing each post's element markers.
	 *
	 * Shared by the initial render and the load-more REST endpoint.
	 *
	 * @since 3.4.0
	 *
	 * @param string   $template   The child marker template (`<!--squad-pg-element:…-->`).
	 * @param WP_Query $query      The post query (already executed, with posts).
	 * @param string   $item_tag   Wrapper tag for each post (default `li`).
	 * @param string   $item_class Extra class on each post wrapper (e.g. `swiper-slide`).
	 *
	 * @return string
	 */
	public static function render_post_items( string $template, WP_Query $query, string $item_tag = 'li', string $item_class = '' ): string {
		$items = '';
		$tag   = preg_replace( '/[^a-z0-9]/', '', strtolower( $item_tag ) );
		$tag   = '' !== $tag ? $tag : 'li';

		while ( $query->have_posts() ) {
			$query->the_post();
			$post = $query->post;

			if ( ! $post instanceof WP_Post ) {
				continue;
			}

			$post_html = self::render_post_template( $template, $post );

			$classes = get_post_class( 'post', $post->ID );
			if ( '' !== $item_class ) {
				array_unshift( $classes, $item_class );
			}

			$items .= sprintf(
				'<%1$s class="%2$s">%3$s</%1$s>',
				$tag,
				esc_attr( implode( ' ', $classes ) ),
				$post_html
			);
		}

		return $items;
	}

	/**
	 * Render the next page of grid items for the load-more REST endpoint.
	 *
	 * Also backs the builder preview {@see self::render_preview()}, which is why the item
	 * wrapper is parameterised — Post Carousel wraps each item in `div.swiper-slide` where
	 * the grid uses a bare `li`.
	 *
	 * @since 3.4.0
	 * @since 5.0.0 Accepts the item wrapper tag and class.
	 *
	 * @param array<string, mixed> $client_args Query arguments sent by the frontend.
	 * @param string               $template    The decoded child marker template.
	 * @param string               $item_tag    Wrapper tag for each rendered item.
	 * @param string               $item_class  Extra class applied to each item wrapper.
	 *
	 * @return string The rendered items, or an empty string when no posts remain.
	 */
	public static function render_more_posts( array $client_args, string $template, string $item_tag = 'li', string $item_class = '' ): string {
		// $client_args comes straight from the (public, unauthenticated) load-more
		// request body, so cap posts_per_page to bound WP_Query memory/CPU and
		// prevent a resource-exhaustion DoS. Filterable for layouts that need more.
		$max_per_page = max( 1, (int) apply_filters( 'divi_squad_post_grid_max_posts_per_page', 100 ) );

		$args = array(
			'post_status'    => array( 'publish' ),
			'perm'           => array( 'readable' ),
			'posts_per_page' => min( absint( $client_args['posts_per_page'] ?? 10 ), $max_per_page ),
			'offset'         => absint( $client_args['offset'] ?? 0 ),
			'orderby'        => sanitize_key( $client_args['orderby'] ?? 'date' ),
			'order'          => 'ASC' === strtoupper( (string) ( $client_args['order'] ?? 'DESC' ) ) ? 'ASC' : 'DESC',
		);

		$args = Post_Term_Filter::apply(
			$args,
			sanitize_key( $client_args['displayBy'] ?? 'recent' ),
			sanitize_text_field( (string) ( $client_args['categories'] ?? '' ) ),
			sanitize_text_field( (string) ( $client_args['tags'] ?? '' ) )
		);

		$exclude = array_filter( array_map( 'absint', explode( ',', (string) ( $client_args['exclude'] ?? '' ) ) ), static fn( int $id ): bool => $id > 0 );
		if ( count( $exclude ) > 0 ) {
			$args['post__not_in'] = $exclude;
		}

		if ( 'on' === ( $client_args['ignoreSticky'] ?? 'off' ) ) {
			$args['ignore_sticky_posts'] = true;
		}

		/** This filter is documented in includes/Builder/Version4/Modules/Post_Grid.php */
		$args  = (array) apply_filters( 'divi_squad_build_post_query_args', $args, $client_args, '' );
		$query = new WP_Query( $args );

		if ( ! $query->have_posts() ) {
			wp_reset_postdata();

			return '';
		}

		$items = self::render_post_items( $template, $query, $item_tag, $item_class );
		wp_reset_postdata();

		return $items;
	}

	/**
	 * Rebuild the post-element marker template from child element configurations.
	 *
	 * On the frontend each Post Grid child emits a `<!--squad-pg-element:…-->` marker and
	 * this module substitutes it per post. In the Visual Builder the children are React
	 * components, so that PHP never runs and there is no template to substitute into.
	 *
	 * The marker payload is derived entirely from the child's own attributes, though, and
	 * the builder has those — so it can send the configurations and let the server rebuild
	 * the identical template. Everything downstream is then the shipped render path.
	 *
	 * @since 5.0.0
	 *
	 * @param array<int, array<string, mixed>> $elements Ordered child element configurations.
	 *
	 * @return string Marker template, or empty string when nothing renderable was supplied.
	 */
	public static function build_element_template( array $elements ): string {
		$markers = array();

		foreach ( $elements as $config ) {
			if ( ! is_array( $config ) ) {
				continue;
			}

			// `none` is the child's unconfigured default and renders nothing on the
			// frontend either; skipping it keeps the preview honest.
			$element = sanitize_key( (string) ( $config['element'] ?? 'none' ) );
			if ( '' === $element || 'none' === $element ) {
				continue;
			}

			$config['element'] = $element;

			$markers[] = sprintf(
				'<!--squad-pg-element:%s-->',
				base64_encode( (string) wp_json_encode( $config ) )
			);
		}

		return implode( '', $markers );
	}

	/**
	 * Render post items for the Visual Builder preview.
	 *
	 * Reuses {@see self::render_more_posts()} — the same allow-listed query building,
	 * `posts_per_page` cap and `render_post_items()` substitution the frontend and the
	 * load-more route use — so the preview cannot drift from what actually ships.
	 *
	 * @since 5.0.0
	 *
	 * Post Carousel renders the same markers through the same substitution, differing only
	 * in its wrapper element, so it previews through here too by passing `div` /
	 * `swiper-slide` — matching what its own `render_callback()` does.
	 *
	 * Takes the module's raw `query` inner-content values rather than mapped query
	 * arguments, so the builder forwards what it already holds and the inner-to-query
	 * mapping stays in {@see self::build_client_query_args()} alone. Duplicating that
	 * mapping in TypeScript would be a second definition free to drift.
	 *
	 * @param array<string, mixed>             $query_inner The module's `query.innerContent` values.
	 * @param array<int, array<string, mixed>> $elements    Ordered child element configurations.
	 * @param string                           $item_tag    Wrapper tag for each item.
	 * @param string                           $item_class  Extra class on each item wrapper.
	 *
	 * @return string Rendered items, or empty string when there is nothing to show.
	 */
	public static function render_preview( array $query_inner, array $elements, string $item_tag = 'li', string $item_class = '' ): string {
		// The preview reaches the module through REST rather than through the block render,
		// so it never passes {@see Module::render_module()} and nothing has resolved its
		// dynamic-content tokens. Resolving here keeps the two entry points equivalent: a
		// field that renders a value on the frontend renders that value in the preview,
		// rather than the raw `$variable(…)$` the builder happens to have stored.
		$query_inner = self::resolve_dynamic_attrs( $query_inner );

		// Element configurations arrive as an ordered list, so each one is resolved on its
		// own — the resolver takes a module's attribute map, not a list of them.
		$elements = array_map(
			static function ( array $element ): array {
				return self::resolve_dynamic_attrs( $element );
			},
			$elements
		);

		$template = self::build_element_template( $elements );

		if ( '' === $template ) {
			return '';
		}

		$client_args = static::build_client_query_args( $query_inner );

		// build_client_query_args() offsets past the first rendered page, because its usual
		// caller is load-more asking for what comes next. A preview is the first page.
		$client_args['offset'] = absint( $query_inner['listPostOffset'] ?? 0 );

		return self::render_more_posts( $client_args, $template, $item_tag, $item_class );
	}

	/**
	 * Build the client-side query arguments carried in the load-more data block.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $inner Query inner-content values.
	 *
	 * @return array<string, mixed>
	 */
	protected static function build_client_query_args( array $inner ): array {
		$per_page = absint( $inner['listPostCount'] ?? 10 );
		$per_page = $per_page > 0 ? $per_page : 10;

		return array(
			'posts_per_page' => $per_page,
			// First load-more request starts after the already-rendered first page.
			'offset'         => $per_page + absint( $inner['listPostOffset'] ?? 0 ),
			'orderby'        => sanitize_key( $inner['listPostOrderBy'] ?? 'date' ),
			'order'          => 'ASC' === strtoupper( (string) ( $inner['listPostOrder'] ?? 'DESC' ) ) ? 'ASC' : 'DESC',
			'displayBy'      => sanitize_key( $inner['listPostDisplayBy'] ?? 'recent' ),
			'categories'     => sanitize_text_field( (string) ( $inner['listPostIncludeCategories'] ?? '' ) ),
			'tags'           => sanitize_text_field( (string) ( $inner['listPostIncludeTags'] ?? '' ) ),
			'exclude'        => sanitize_text_field( (string) ( $inner['listPostExclude'] ?? '' ) ),
			'ignoreSticky'   => 'on' === ( $inner['listPostIgnoreSticky'] ?? 'off' ) ? 'on' : 'off',
			'builder'        => 'divi-5',
		);
	}

	/**
	 * Assemble the grid: the list of items, then Load More and pagination beneath it.
	 *
	 * Kept apart from {@see self::render_callback()} so a module that has to build its own query
	 * — the premium CPT Grid names a post type, which this class does not — can still render the
	 * same furniture rather than restating the column variables, the Load More button and the
	 * pagination for itself. Late static binding throughout, so those overrides apply.
	 *
	 * @since 5.0.1
	 *
	 * @param array<string, mixed> $inner    Query inner-content values.
	 * @param WP_Query             $query    The query the items came from.
	 * @param string               $items    The already-rendered items.
	 * @param string               $template The child marker template, replayed by Load More.
	 *
	 * @return string
	 */
	protected static function render_grid( array $inner, WP_Query $query, string $items, string $template ): string {
		$columns = absint( $inner['listNumberOfColumns'] ?? 3 );
		$columns = $columns > 0 ? $columns : 3;
		$gap     = static::sanitize_css_length( (string) ( $inner['listItemGap'] ?? '30px' ) );
		$gap     = '' !== $gap ? $gap : '30px';

		$grid_html = sprintf(
			'<ul class="squad-post-container" style="list-style-type: none; --squad-post-grid-columns: %1$d; --squad-post-grid-gap: %2$s;">%3$s</ul>',
			$columns,
			esc_attr( $gap ),
			$items
		);

		$grid_html .= static::render_load_more( $inner, $query, $template );
		$grid_html .= static::render_pagination( $inner, $query );

		return $grid_html;
	}

	/**
	 * Render the AJAX load-more button + data block when enabled.
	 *
	 * Emits the same DOM contract as the Divi 4 module so the shared
	 * `play-load-more-posts` frontend script can drive it. The marker template is
	 * base64-encoded so its HTML comments survive REST request sanitisation.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $inner    Query inner-content values.
	 * @param WP_Query             $query    The post query.
	 * @param string               $template The child marker template.
	 *
	 * @return string
	 */
	protected static function render_load_more( array $inner, WP_Query $query, string $template ): string {
		if ( 'on' !== ( $inner['loadMoreEnable'] ?? 'off' ) ) {
			return '';
		}

		$per_page = absint( $inner['listPostCount'] ?? 10 );
		$per_page = $per_page > 0 ? $per_page : 10;

		// Nothing left to load beyond the first page.
		if ( (int) $query->found_posts <= $per_page ) {
			return '';
		}

		$text = (string) ( $inner['loadMoreText'] ?? '' );
		$text = '' !== $text ? $text : esc_html__( 'Load More', 'squad-modules-for-divi' );

		// Enqueue the shared frontend load-more handler.
		wp_enqueue_script( 'squad-module-post-grid' );

		$button_options = array(
			'endpoint_url'   => 'squad-modules-for-divi/v1/module/post-grid/load-more-divi5',
			'posts_per_page' => $per_page,
			'total_posts'    => (int) $query->found_posts,
			'total_pages'    => (int) $query->max_num_pages,
		);

		$query_options = array(
			'query_args' => static::build_client_query_args( $inner ),
			'content'    => base64_encode( $template ),
		);

		// Optional button icon.
		$icon_html = self::render_load_more_media( $inner );

		$placement  = 'right' === ( $inner['loadMoreIconPlacement'] ?? 'left' ) ? 'right' : 'left';
		$text_html  = sprintf( '<span class="button-text">%s</span>', esc_html( $text ) );
		$inner_html = 'right' === $placement ? $text_html . $icon_html : $icon_html . $text_html;

		$button_class = 'squad-load-more-button et_pb_with_background';
		if ( 'on' !== ( $inner['loadMoreSpinnerShow'] ?? 'on' ) ) {
			$button_class .= ' squad-no-spinner';
		}

		return sprintf(
			'<div class="squad-load-more-button-wrapper" data-options=\'%1$s\'><script type="application/json" style="display: none">%2$s</script><div class="%3$s">%4$s</div></div>',
			(string) wp_json_encode( $button_options ),
			(string) wp_json_encode( $query_options ),
			esc_attr( $button_class ),
			$inner_html
		);
	}

	/**
	 * The Load More button's icon, or an image in its place.
	 *
	 * The classic builder lets the button show either, chosen by its icon type. Divi 5 rendered
	 * only the icon, so the image and its dimensions had nothing to apply to.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $inner The query attributes, where the Load More settings live.
	 *
	 * @return string The markup, or an empty string when neither is set.
	 */
	protected static function render_load_more_media( array $inner ): string {
		$type = (string) ( $inner['loadMoreIconType'] ?? 'icon' );

		// The classic builder can keep the icon out of sight until the button is hovered; this
		// class is what the reveal rules hang on.
		$wrapper = 'on' === ( $inner['loadMoreIconOnHover'] ?? '' )
			? 'squad-icon-wrapper show-on-hover'
			: 'squad-icon-wrapper';

		if ( 'image' === $type ) {
			$raw = $inner['loadMoreImage'] ?? '';
			$src = self::resolve_upload_url( $raw );

			if ( '' === $src ) {
				return '';
			}

			$alt = is_array( $raw ) ? ( $raw['alt'] ?? $raw['titleText'] ?? '' ) : '';

			return sprintf(
				'<span class="%3$s"><span class="icon-element"><img src="%1$s" alt="%2$s" class="squad-button-image et_pb_image_wrap" /></span></span>',
				esc_url( $src ),
				esc_attr( $alt ),
				esc_attr( $wrapper )
			);
		}

		if ( 'none' === $type ) {
			return '';
		}

		$char = self::resolve_icon( $inner['loadMoreIcon'] ?? array() );

		return '' === $char
			? ''
			: sprintf(
				'<span class="%2$s"><span class="icon-element"><span class="et-pb-icon squad-button-icon">%1$s</span></span></span>',
				esc_html( $char ),
				esc_attr( $wrapper )
			);
	}
	/**
	 * The Load More button's icon, its own width, and the spinner shown while it works.
	 *
	 * Divi styles the button itself through the decorations the `loadMoreButton` element
	 * declares. What it has no decoration for is the icon inside it, how the two are arranged,
	 * and the spinner — which is not in the rendered markup at all: the frontend script appends
	 * `<span class="spinner">` when a request starts, and the module's own stylesheet draws it
	 * as one ring with a transparent top.
	 *
	 * The classic builder's spinner is two rings drawn on `::before` and `::after`, so its two
	 * colours map onto this one differently: the moving colour is the ring, and the track colour
	 * is the segment the classic builder left transparent.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed  $value The query attributes, which is where the Load More settings live.
	 * @param string $part  Which selector is being written: `button`, `icon`, `wrapper` or `spinner`.
	 *
	 * @return string The declarations, or an empty string when none apply.
	 */
	protected static function squad_load_more_declarations( $value, string $part ): string {
		$inner        = (array) $value;
		$declarations = '';

		if ( 'reveal' === $part || 'revealHover' === $part ) {
			if ( 'on' !== ( $inner['loadMoreIconOnHover'] ?? '' ) ) {
				return '';
			}

			if ( 'revealHover' === $part ) {
				return self::icon_reveal_hover_declarations();
			}

			// How far the icon travels is its own size, and an image's size is a width rather
			// than a font size — the classic builder reads whichever the icon type points at.
			$is_image  = 'image' === (string) ( $inner['loadMoreIconType'] ?? 'icon' );
			$size      = $is_image ? ( $inner['loadMoreImageWidth'] ?? '' ) : ( $inner['loadMoreIconSize'] ?? '' );
			$move_icon = (string) ( $inner['loadMoreIconHoverMoveIcon'] ?? '' );

			return self::icon_reveal_declarations(
				(string) ( $inner['loadMoreIconPlacement'] ?? 'right' ),
				(string) $size,
				'on' === $move_icon
			);
		}

		if ( 'button' === $part ) {
			$gap = self::squad_load_more_length( (string) ( $inner['loadMoreIconGap'] ?? '' ) );

			if ( '' !== $gap ) {
				$declarations .= "gap:{$gap};";
			}

			$alignment = (string) ( $inner['loadMoreElementsAlignment'] ?? '' );

			if ( in_array( $alignment, array( 'flex-start', 'center', 'flex-end', 'space-between' ), true ) ) {
				$declarations .= "justify-content:{$alignment};";
			}

			if ( 'on' === ( $inner['loadMoreCustomWidth'] ?? '' ) ) {
				$width = self::squad_load_more_length( (string) ( $inner['loadMoreWidth'] ?? '' ) );

				if ( '' !== $width ) {
					$declarations .= "width:{$width};";
				}
			}
		}

		if ( 'image' === $part ) {
			$width = self::squad_load_more_length( (string) ( $inner['loadMoreImageWidth'] ?? '' ) );

			if ( '' !== $width ) {
				$declarations .= "width:{$width};";
			}

			$height = self::squad_load_more_length( (string) ( $inner['loadMoreImageHeight'] ?? '' ) );

			if ( '' !== $height ) {
				$declarations .= "height:{$height};";
			}
		}

		if ( 'icon' === $part ) {
			$colour = self::squad_load_more_colour( (string) ( $inner['loadMoreIconColor'] ?? '' ) );

			if ( '' !== $colour ) {
				$declarations .= "color:{$colour};";
			}

			$size = self::squad_load_more_length( (string) ( $inner['loadMoreIconSize'] ?? '' ) );

			if ( '' !== $size ) {
				$declarations .= "font-size:{$size};";
			}
		}

		if ( 'wrapper' === $part ) {
			$alignment = (string) ( $inner['loadMoreHorizontalAlignment'] ?? '' );

			if ( in_array( $alignment, array( 'flex-start', 'center', 'flex-end' ), true ) ) {
				$declarations .= "justify-content:{$alignment};";
			}
		}

		if ( 'spinner' === $part ) {
			$colour = self::squad_load_more_colour( (string) ( $inner['loadMoreSpinnerColor'] ?? '' ) );

			if ( '' !== $colour ) {
				$declarations .= "border-color:{$colour};";
			}

			$track = self::squad_load_more_colour( (string) ( $inner['loadMoreSpinnerTrackColor'] ?? '' ) );

			if ( '' !== $track ) {
				$declarations .= "border-top-color:{$track};";
			}

			$size = self::squad_load_more_length( (string) ( $inner['loadMoreSpinnerSize'] ?? '' ) );

			if ( '' !== $size ) {
				$declarations .= "width:{$size};height:{$size};";
			}
		}

		return $declarations;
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
	protected static function squad_load_more_length( string $value ): string {
		$raw = trim( $value );

		if ( 1 === preg_match( '/^\d+(\.\d+)?$/', $raw ) ) {
			return "{$raw}px";
		}

		return self::sanitize_css_length( $raw );
	}

	/**
	 * A colour, or an empty string.
	 *
	 * @since 5.0.0
	 *
	 * @param string $value The stored value.
	 *
	 * @return string
	 */
	protected static function squad_load_more_colour( string $value ): string {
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
	 * Substitute one post's elements into the child template.
	 *
	 * Divi 4 wraps the elements in a `.post-elements` box and lets a child opt out of it,
	 * which is what its Place Outside The Wrapper switch does — the element then sits
	 * beside the box rather than inside it, so it can span the post while the rest stays
	 * grouped. Divi 5 emitted no wrapper at all, which left that switch with nothing to
	 * mean and every wrapper-scoped design setting pointing at an element that was never
	 * rendered.
	 *
	 * The template is walked twice only when a child actually opts out; otherwise one pass
	 * produces the wrapper and nothing else, so the common case gains no empty markup.
	 *
	 * @since 5.0.0
	 *
	 * @param string  $template The child marker template.
	 * @param WP_Post $post     The post being rendered.
	 *
	 * @return string
	 */
	protected static function render_post_template( string $template, WP_Post $post ): string {
		$inside  = self::replace_element_markers( $template, $post, false );
		$outside = self::has_outside_element( $template ) ? self::replace_element_markers( $template, $post, true ) : '';

		return sprintf( '<div class="post-elements">%1$s</div>%2$s', $inside, $outside );
	}

	/**
	 * Whether any child in the template asked to sit outside the elements wrapper.
	 *
	 * @since 5.0.0
	 *
	 * @param string $template The child marker template.
	 *
	 * @return bool
	 */
	protected static function has_outside_element( string $template ): bool {
		if ( 0 === preg_match_all( '/<!--squad-pg-element:([A-Za-z0-9+\/=]+)-->/', $template, $matches ) ) {
			return false;
		}

		foreach ( $matches[1] as $encoded ) {
			$config = json_decode( (string) base64_decode( $encoded, true ), true );

			if ( is_array( $config ) && 'on' === (string) ( $config['elementOutside'] ?? 'off' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Replace the markers belonging to one side of the wrapper, blanking the rest.
	 *
	 * @since 5.0.0
	 *
	 * @param string  $template The child marker template.
	 * @param WP_Post $post     The post being rendered.
	 * @param bool    $outside  True for the children placed outside the wrapper.
	 *
	 * @return string
	 */
	protected static function replace_element_markers( string $template, WP_Post $post, bool $outside ): string {
		return (string) preg_replace_callback(
			'/<!--squad-pg-element:([A-Za-z0-9+\/=]+)-->/',
			static function ( $matches ) use ( $post, $outside ): string {
				$config = json_decode( (string) base64_decode( $matches[1], true ), true );

				if ( ! is_array( $config ) ) {
					return '';
				}

				$is_outside = 'on' === (string) ( $config['elementOutside'] ?? 'off' );

				return $is_outside === $outside ? self::render_post_element( $config, $post ) : '';
			},
			$template
		);
	}

	/**
	 * Render a single post element from its child config + the current post.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $config The child element configuration.
	 * @param WP_Post              $post   The current post.
	 *
	 * @return string
	 */
	protected static function render_post_element( array $config, WP_Post $post ): string {
		$element = sanitize_key( $config['element'] ?? 'none' );
		$class   = sprintf( 'et_pb_with_background squad-post-element squad-post-element__%s', esc_attr( $element ) );

		switch ( $element ) {
			case 'title':
				$out = self::element_title( $config, $post, $class );
				break;
			case 'image':
			case 'featured_image':
				$out = self::element_image( $config, $post, $class );
				break;
			case 'content':
				$out = self::element_content( $config, $post, $class );
				break;
			case 'author':
				$out = self::element_author( $config, $post, $class );
				break;
			case 'gravatar':
				$out = self::element_gravatar( $config, $post, $class );
				break;
			case 'custom_field':
				$out = self::element_custom_field( $config, $post, $class );
				break;
			case 'advanced_custom_field':
				$out = self::element_acf( $config, $post, $class );
				break;
			case 'date':
				$out = self::element_date( $config, $post, $class );
				break;
			case 'read_more':
				$out = self::element_read_more( $config, $post, $class );
				break;
			case 'comments':
				$out = self::element_comments( $config, $post, $class );
				break;
			case 'categories':
				$out = self::element_categories( $config, $post, $class );
				break;
			case 'tags':
				$out = self::element_tags( $config, $post, $class );
				break;
			case 'custom_text':
				$out = self::element_custom_text( $config, $class );
				break;
			case 'custom_icon':
				// Empty wrapper; the icon is injected by maybe_prepend_icon().
				$out = sprintf( '<div class="%s"></div>', esc_attr( $class ) );
				break;
			case 'divider':
				$out = sprintf( '<div class="%s"><span class="divider-element"></span></div>', esc_attr( $class ) );
				break;
			default:
				$out = '';
		}

		return self::maybe_prepend_icon( $out, $config, $element, $class );
	}

	/**
	 * The inner markup of an element icon, which can be a glyph, an image or text.
	 *
	 * The classic builder offers all three under one Icon Type switch; Divi 5 previously
	 * drew only the glyph, so choosing image or text produced nothing at all.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $config Element config.
	 *
	 * @return string The icon markup, or an empty string when there is nothing to draw.
	 */
	protected static function render_element_icon_inner( array $config ): string {
		switch ( (string) ( $config['elementIconType'] ?? 'icon' ) ) {
			case 'none':
				return '';

			case 'image':
				$image = self::resolve_upload_url( $config['elementImage'] ?? '' );

				return '' !== $image
					? sprintf(
						'<img class="squad-element-icon-image" src="%1$s" alt="%2$s" />',
						esc_url( $image ),
						esc_attr( (string) ( $config['elementImageAlt'] ?? '' ) )
					)
					: '';

			case 'text':
				$text = (string) ( $config['elementIconText'] ?? '' );

				return '' !== $text
					? sprintf( '<span class="squad-element-icon-text">%1$s</span>', esc_html( $text ) )
					: '';

			default:
				$icon_char = self::resolve_icon( $config['elementIcon'] ?? array() );

				return '' !== $icon_char
					? sprintf( '<span class="et-pb-icon squad-element-icon">%1$s</span>', esc_html( $icon_char ) )
					: '';
		}
	}

	/**
	 * The optional second icon shown beside an element's title.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $config Element config.
	 *
	 * @return string The icon markup, or an empty string when it is switched off or unset.
	 */
	protected static function render_title_icon( array $config ): string {
		if ( 'on' !== (string) ( $config['elementTitleIconEnable'] ?? 'off' ) ) {
			return '';
		}

		$icon_char = self::resolve_icon( $config['elementTitleIcon'] ?? array() );
		if ( '' === $icon_char ) {
			return '';
		}

		// As with the element icon, hover reveal is a class so the icon stays in the markup.
		$hover_class = 'on' === (string) ( $config['elementTitleIconShowOnHover'] ?? 'off' )
			? ' show-on-hover'
			: '';

		return sprintf(
			'<span class="et-pb-icon squad-element-title-icon%2$s">%1$s</span>',
			esc_html( $icon_char ),
			esc_attr( $hover_class )
		);
	}

	/**
	 * Inject the optional element icon for eligible element types.
	 *
	 * @since 3.4.0
	 *
	 * @param string               $html    The rendered element HTML.
	 * @param array<string, mixed> $config  Element config.
	 * @param string               $element The element type.
	 * @param string               $class   The element wrapper class.
	 *
	 * @return string
	 */
	protected static function maybe_prepend_icon( string $html, array $config, string $element, string $class ): string {
		if ( '' === $html ) {
			return $html;
		}

		// Icons are only meaningful on text-like elements (mirrors the Divi 4 module).
		$not_eligible = array( 'none', 'image', 'featured_image', 'content', 'gravatar', 'divider' );
		if ( in_array( $element, $not_eligible, true ) ) {
			return $html;
		}

		$icon_inner = self::render_element_icon_inner( $config );
		if ( '' === $icon_inner ) {
			return $html;
		}

		$placement = 'right' === ( $config['elementIconPlacement'] ?? 'left' ) ? 'right' : 'left';

		/*
		 * The stylesheet reveals the icon on hover from this class, which is why the choice
		 * is a class rather than a rule: the icon has to exist in the markup either way for
		 * the transition to have something to move.
		 */
		$hover_classes = '';
		if ( 'on' === (string) ( $config['elementIconOnHover'] ?? 'off' ) ) {
			$hover_classes = ' show-on-hover';
			if ( 'on' === (string) ( $config['elementIconHoverMoveIcon'] ?? 'off' ) ) {
				$hover_classes .= ' move-icon-on-hover';
			}
		}

		$icon_html = sprintf(
			'<span class="squad-element-icon-wrapper placement-%1$s%3$s"><span class="icon-element">%2$s</span></span>',
			esc_attr( $placement ),
			$icon_inner,
			esc_attr( $hover_classes )
		);

		// Insert the icon just inside the element wrapper, before or after the body.
		$open = sprintf( '<div class="%s">', esc_attr( $class ) );
		if ( 'right' === $placement ) {
			return (string) preg_replace( '/<\/div>$/', $icon_html . '</div>', $html, 1 );
		}

		return str_replace( $open, $open . $icon_html, $html );
	}

	/**
	 * Title element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_title( array $config, WP_Post $post, string $class ): string {
		if ( '' === $post->post_title ) {
			return '';
		}

		$tag    = self::sanitize_tag( (string) ( $config['elementTitleTag'] ?? 'span' ) );
		$output = sprintf(
			'<%1$s class="element-text">%2$s%3$s</%1$s>',
			esc_attr( $tag ),
			esc_html( $post->post_title ),
			// Inside the heading rather than beside it, so the icon stays on the same line
			// as the title however the title wraps.
			self::render_title_icon( $config )
		);

		if ( 'on' === ( $config['linkToPost'] ?? 'off' ) ) {
			$output = sprintf( '<a href="%s" title="%s">%s</a>', esc_url( (string) get_permalink( $post->ID ) ), esc_attr( $post->post_title ), $output );
		}

		return sprintf( '<div class="%s">%s</div>', esc_attr( $class ), $output );
	}

	/**
	 * Featured image element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_image( array $config, WP_Post $post, string $class ): string {
		$image = get_the_post_thumbnail( $post->ID, 'full' );
		if ( '' === $image ) {
			return '';
		}

		if ( 'on' === ( $config['linkToPost'] ?? 'off' ) ) {
			$image = sprintf( '<a href="%s" class="image-link">%s</a>', esc_url( (string) get_permalink( $post->ID ) ), $image );
		}

		return sprintf( '<div class="%s">%s</div>', esc_attr( $class ), wp_kses_post( $image ) );
	}

	/**
	 * Content / excerpt element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_content( array $config, WP_Post $post, string $class ): string {
		$use_excerpt = 'on' === ( $config['elementExcerpt'] ?? 'off' );
		$content     = $use_excerpt ? $post->post_excerpt : wp_strip_all_tags( $post->post_content );

		if ( '' === $content ) {
			return '';
		}

		if ( 'on' === ( $config['elementContentLength'] ?? 'off' ) ) {
			$length = absint( $config['elementContentLengthValue'] ?? 20 );
			$words  = preg_split( '/\s+/', trim( $content ) );
			$words  = false !== $words ? $words : array();
			if ( count( $words ) > $length ) {
				$content = implode( ' ', array_slice( $words, 0, $length ) ) . '&hellip;';
			}
		}

		return sprintf( '<div class="%s"><span>%s</span></div>', esc_attr( $class ), wp_kses_post( $content ) );
	}

	/**
	 * Author element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_author( array $config, WP_Post $post, string $class ): string {
		$author = get_userdata( absint( $post->post_author ) );
		if ( false === $author ) {
			return '';
		}

		$type = sanitize_key( $config['elementAuthorNameType'] ?? 'nickname' );
		switch ( $type ) {
			case 'display':
				$name = $author->display_name;
				break;
			case 'first':
				$name = $author->first_name;
				break;
			case 'last':
				$name = $author->last_name;
				break;
			case 'full':
				$name = trim( $author->first_name . ' ' . $author->last_name );
				break;
			default:
				$name = $author->nickname;
		}
		$name = '' !== $name ? $name : $author->display_name;

		if ( 'on' === ( $config['linkToAuthor'] ?? 'off' ) ) {
			$content = sprintf( '<a href="%s">%s</a>', esc_url( (string) get_author_posts_url( $author->ID ) ), esc_html( $name ) );
		} else {
			$content = esc_html( $name );
		}

		return sprintf( '<div class="%s"><span>%s</span></div>', esc_attr( $class ), $content );
	}

	/**
	 * Date element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_date( array $config, WP_Post $post, string $class ): string {
		$type = sanitize_key( $config['elementDateType'] ?? 'publish' );
		$date = 'modified' === $type ? $post->post_modified : $post->post_date;

		$format = (string) ( $config['elementDateFormat'] ?? '' );
		$format = '' !== $format ? $format : 'M j, Y';

		$timestamp = strtotime( $date );
		$formatted = false !== $timestamp ? wp_date( $format, $timestamp ) : false;

		return sprintf(
			'<div class="%s"><time datetime="%s">%s</time></div>',
			esc_attr( $class ),
			esc_attr( $date ),
			esc_html( false !== $formatted ? $formatted : $date )
		);
	}

	/**
	 * Read more element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_read_more( array $config, WP_Post $post, string $class ): string {
		$text = (string) ( $config['elementReadMoreText'] ?? '' );
		$text = '' !== $text ? $text : esc_html__( 'Read More', 'squad-modules-for-divi' );

		return sprintf(
			'<div class="%s"><a href="%s">%s</a></div>',
			esc_attr( $class ),
			esc_url( (string) get_permalink( $post->ID ) ),
			esc_html( $text )
		);
	}

	/**
	 * Comments count element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_comments( array $config, WP_Post $post, string $class ): string {
		$count  = (int) get_comments_number( $post->ID );
		$before = (string) ( $config['elementCommentBefore'] ?? '' );
		$after  = (string) ( $config['elementCommentAfter'] ?? '' );

		$text = '' !== $before || '' !== $after
			? $before . (string) $count . $after
			// translators: %s: formatted number of comments.
			: sprintf( _n( '%s Comment', '%s Comments', $count, 'squad-modules-for-divi' ), number_format_i18n( $count ) );

		return sprintf(
			'<div class="%s"><span class="element-text">%s</span></div>',
			esc_attr( $class ),
			esc_html( $text )
		);
	}

	/**
	 * Author avatar (gravatar) element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_gravatar( array $config, WP_Post $post, string $class ): string {
		$size     = absint( $config['elementGravatarSize'] ?? 40 );
		$gravatar = get_avatar( $post->post_author, $size > 0 ? $size : 40 );

		if ( false === $gravatar || '' === $gravatar ) {
			return '';
		}

		if ( 'on' === ( $config['linkToGravatar'] ?? 'off' ) ) {
			$gravatar = sprintf( '<a href="%s">%s</a>', esc_url( (string) get_author_posts_url( (int) $post->post_author ) ), $gravatar );
		}

		return sprintf( '<div class="%s">%s</div>', esc_attr( $class ), wp_kses_post( $gravatar ) );
	}

	/**
	 * Custom field (post meta) element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_custom_field( array $config, WP_Post $post, string $class ): string {
		$key = (string) ( $config['elementCustomFieldName'] ?? '' );
		if ( '' === $key ) {
			return '';
		}

		try {
			$fields = divi_squad()->custom_fields_element->get( 'custom_fields' );
			if ( ! $fields instanceof Collection_Interface || ! $fields->has_field( $post->ID, $key ) ) {
				return '';
			}
			$value = $fields->get_field_value( $post->ID, $key );
		} catch ( Throwable $e ) {
			// Dropping one element keeps the rest of the grid rendering, which is the right
			// call — doing it silently was not, because a broken custom-field integration
			// then looks exactly like an empty field. Not reported: this runs once per post,
			// so a grid would send the same failure dozens of times per render.
			divi_squad()->log_error( $e, sprintf( 'Failed to read custom field "%s" for post %d', $key, $post->ID ), false );

			return '';
		}

		if ( '' === (string) $value ) {
			return '';
		}

		return sprintf(
			'<div class="%s"><span class="element-text">%s%s%s</span></div>',
			esc_attr( $class ),
			esc_html( (string) ( $config['elementCustomFieldBefore'] ?? '' ) ),
			esc_html( (string) $value ),
			esc_html( (string) ( $config['elementCustomFieldAfter'] ?? '' ) )
		);
	}

	/**
	 * Advanced Custom Field (ACF) element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_acf( array $config, WP_Post $post, string $class ): string {
		$key = (string) ( $config['elementAcfName'] ?? '' );
		if ( '' === $key ) {
			return '';
		}

		try {
			$fields = divi_squad()->custom_fields_element->get( 'custom_fields' );
			if ( ! $fields instanceof Collection_Interface || ! $fields->has_field( $post->ID, $key ) ) {
				return '';
			}
			$value = $fields->get_field_value( $post->ID, $key );
		} catch ( Throwable $e ) {
			// Same reasoning as element_custom_field(): degrade to dropping this one
			// element, but leave a trace, and do not report once per post in a grid.
			divi_squad()->log_error( $e, sprintf( 'Failed to read ACF field "%s" for post %d', $key, $post->ID ), false );

			return '';
		}

		if ( '' === (string) $value ) {
			return '';
		}

		return sprintf(
			'<div class="%s"><span class="element-text">%s%s%s</span></div>',
			esc_attr( $class ),
			esc_html( (string) ( $config['elementAcfBefore'] ?? '' ) ),
			wp_kses_post( (string) $value ),
			esc_html( (string) ( $config['elementAcfAfter'] ?? '' ) )
		);
	}

	/**
	 * Categories element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_categories( array $config, WP_Post $post, string $class ): string {
		$categories = wp_get_post_categories( $post->ID, array( 'fields' => 'all' ) );
		if ( is_wp_error( $categories ) || 0 === count( $categories ) ) {
			return '';
		}

		$link  = 'on' === ( $config['linkToCategories'] ?? 'off' );
		$links = array();
		foreach ( $categories as $category ) {
			$links[] = $link
				? sprintf( '<a href="%s">%s</a>', esc_url( (string) get_category_link( $category->term_id ) ), esc_html( $category->name ) )
				: esc_html( $category->name );
		}

		$sep = (string) ( $config['elementCategoriesSepa'] ?? '' );
		$sep = '' !== $sep ? esc_html( $sep ) : ', ';

		return sprintf( '<div class="%s"><span class="element-text">%s</span></div>', esc_attr( $class ), implode( $sep, $links ) );
	}

	/**
	 * Tags element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param WP_Post              $post   Post.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_tags( array $config, WP_Post $post, string $class ): string {
		$tags = wp_get_post_tags( $post->ID );
		if ( is_wp_error( $tags ) || 0 === count( $tags ) ) {
			return '';
		}

		$link  = 'on' === ( $config['linkToTags'] ?? 'off' );
		$links = array();
		foreach ( $tags as $tag ) {
			$links[] = $link
				? sprintf( '<a href="%s">%s</a>', esc_url( (string) get_tag_link( $tag->term_id ) ), esc_html( $tag->name ) )
				: esc_html( $tag->name );
		}

		$sep = (string) ( $config['elementTagsSepa'] ?? '' );
		$sep = '' !== $sep ? esc_html( $sep ) : ', ';

		return sprintf( '<div class="%s"><span class="element-text">%s</span></div>', esc_attr( $class ), implode( $sep, $links ) );
	}

	/**
	 * Custom text element.
	 *
	 * @param array<string, mixed> $config Element config.
	 * @param string               $class  Wrapper class.
	 *
	 * @return string
	 */
	protected static function element_custom_text( array $config, string $class ): string {
		$text = (string) ( $config['elementCustomText'] ?? '' );
		if ( '' === $text ) {
			return '';
		}

		return sprintf( '<div class="%s"><span class="element-text">%s</span></div>', esc_attr( $class ), wp_kses_post( $text ) );
	}

	/**
	 * Restrict a title tag to a safe set.
	 *
	 * @param string $tag The requested tag.
	 *
	 * @return string
	 */
	protected static function sanitize_tag( string $tag ): string {
		$allowed = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span', 'div' );

		return in_array( $tag, $allowed, true ) ? $tag : 'span';
	}

	/**
	 * Render numbered pagination for the query when enabled.
	 *
	 * @since 3.4.0
	 *
	 * @param array<string, mixed> $inner Query inner-content values.
	 * @param WP_Query             $query The post query.
	 *
	 * @return string
	 */
	protected static function render_pagination( array $inner, WP_Query $query ): string {
		if ( 'on' !== ( $inner['paginationEnable'] ?? 'off' ) ) {
			return '';
		}

		$total = (int) $query->max_num_pages;
		if ( $total <= 1 ) {
			return '';
		}

		$current = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

		$icon_only    = 'on' === ( $inner['paginationIconOnly'] ?? 'off' );
		$show_numbers = 'on' === ( $inner['paginationNumbersEnable'] ?? 'off' );

		$prev_text = (string) ( $inner['paginationPrevText'] ?? '' );
		$prev_text = '' !== $prev_text ? $prev_text : esc_html__( 'Previous', 'squad-modules-for-divi' );
		$next_text = (string) ( $inner['paginationNextText'] ?? '' );
		$next_text = '' !== $next_text ? $next_text : esc_html__( 'Next', 'squad-modules-for-divi' );

		$prev_icon = self::render_pagination_icon( self::resolve_icon( $inner['paginationOldEntriesIcon'] ?? array() ), 'old' );
		$next_icon = self::render_pagination_icon( self::resolve_icon( $inner['paginationNextEntriesIcon'] ?? array() ), 'next' );

		$prev = $prev_icon . ( $icon_only ? '' : sprintf( '<span class="entries-text">%s</span>', esc_html( $prev_text ) ) );
		$next = ( $icon_only ? '' : sprintf( '<span class="entries-text">%s</span>', esc_html( $next_text ) ) ) . $next_icon;

		// Never let prev/next render empty (e.g. icon-only with no icon set).
		if ( '' === trim( $prev ) ) {
			$prev = esc_html( $prev_text );
		}
		if ( '' === trim( $next ) ) {
			$next = esc_html( $next_text );
		}

		$links_result = paginate_links(
			array(
				'base'      => esc_url_raw( (string) add_query_arg( 'paged', '%#%' ) ),
				'format'    => '',
				'current'   => $current,
				'total'     => $total,
				'prev_text' => $prev,
				'next_text' => $next,
				'type'      => 'array',
			)
		);

		// With 'type' => 'array', paginate_links() yields a list of link strings, but
		// returns void/null when there are fewer than two pages; casting that union to
		// an array gives an empty array in that case, which short-circuits below.
		$links = array_values( (array) $links_result );

		if ( count( $links ) === 0 ) {
			return '';
		}

		$has_prev = false !== strpos( (string) $links[0], 'prev' );
		$has_next = false !== strpos( (string) $links[ count( $links ) - 1 ], 'next' );

		$prev_html = '';
		$next_html = '';
		if ( $has_prev ) {
			$prev_html = str_replace( 'page-numbers', 'pagination-entries', (string) array_shift( $links ) );
		}
		if ( $has_next ) {
			$next_html = str_replace( 'page-numbers', 'pagination-entries', (string) array_pop( $links ) );
		}

		$numbers_html = '';
		if ( $show_numbers && count( $links ) > 0 ) {
			$numbers_html = sprintf( '<div class="pagination-numbers">%s</div>', implode( '', $links ) );
		}

		return sprintf(
			'<div class="squad-pagination clearfix">%s%s%s</div>',
			wp_kses_post( $prev_html ),
			wp_kses_post( $numbers_html ),
			wp_kses_post( $next_html )
		);
	}

	/**
	 * Render a pagination entry icon from an icon-picker value.
	 *
	 * @since 3.4.0
	 *
	 * @param string $icon The icon-picker value.
	 * @param string $dir  Either `old` (previous) or `next`.
	 *
	 * @return string
	 */
	protected static function render_pagination_icon( string $icon, string $dir ): string {
		if ( '' === $icon ) {
			return '';
		}

		// $icon is already the decoded glyph character from resolve_icon().
		return sprintf(
			'<span class="et-pb-icon squad-pagination_%1$s_entries-icon">%2$s</span>',
			esc_attr( $dir ),
			esc_html( $icon )
		);
	}

	/**
	 * Render a builder notice block.
	 *
	 * @param string $message The message.
	 *
	 * @return string
	 */
	protected static function render_notice( string $message ): string {
		return sprintf( '<div class="squad-notice squad-post-grid-notice">%s</div>', esc_html( $message ) );
	}
}
