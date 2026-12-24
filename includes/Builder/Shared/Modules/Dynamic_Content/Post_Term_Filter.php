<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName

/**
 * Term filtering for the post modules, shared by both builders.
 *
 * @since   5.0.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

declare( strict_types=1 );

namespace DiviSquad\Builder\Shared\Modules\Dynamic_Content;

use WP_Post;
use WP_Term;

defined( 'ABSPATH' ) || exit;

/**
 * Turn a stored category or tag selection into query arguments.
 *
 * Post Grid and Post Carousel both store the selection as one comma-separated string and both
 * handed it almost directly to `WP_Query`, which does not read it the way the settings panel
 * implies:
 *
 * - `tag__in` takes an array. Given the string `"5,7"` WordPress wraps it as `array( '5,7' )`
 *   and casts that to the integer `5`, so choosing several tags silently filtered by the
 *   first one alone.
 * - The classic builder's category field offers `All Categories` and `Current Category`
 *   alongside the real terms, and stores them as the words `all` and `current`. Passed to
 *   `cat`, WordPress casts each to `0` and drops the filter, so `Current Category` showed
 *   every post on the site rather than the current one's.
 *
 * Categories keep going to `cat` rather than `category__in`: `cat` includes posts in child
 * categories and `category__in` does not, and changing that would quietly alter what existing
 * pages show.
 *
 * @since 5.0.0
 */
class Post_Term_Filter {

	/**
	 * The classic builder's "every category" option.
	 *
	 * @since 5.0.0
	 * @var string
	 */
	public const META_ALL = 'all';

	/**
	 * The classic builder's "whatever category this page is about" option.
	 *
	 * @since 5.0.0
	 * @var string
	 */
	public const META_CURRENT = 'current';

	/**
	 * Add the term filter a module's settings ask for.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $query_args The query arguments so far.
	 * @param string               $display_by Which selection applies: `category`, `tag` or neither.
	 * @param string               $categories The stored category selection.
	 * @param string               $tags       The stored tag selection.
	 *
	 * @return array<string, mixed> The query arguments, filtered.
	 */
	public static function apply( array $query_args, string $display_by, string $categories, string $tags ): array {
		if ( 'category' === $display_by && '' !== $categories ) {
			return self::apply_categories( $query_args, $categories );
		}

		if ( 'tag' === $display_by && '' !== $tags ) {
			// Zeros are dropped rather than passed on: `wp_parse_id_list()` keeps them, and a
			// term id of 0 matches nothing, so one stray comma would empty the whole grid.
			$ids = array_values(
				array_filter( wp_parse_id_list( $tags ), static fn( int $id ): bool => $id > 0 )
			);

			if ( count( $ids ) > 0 ) {
				$query_args['tag__in'] = $ids;
			}
		}

		return $query_args;
	}

	/**
	 * Resolve a category selection, including the two words that are not term ids.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $query_args The query arguments so far.
	 * @param string               $value      The stored selection.
	 *
	 * @return array<string, mixed> The query arguments, filtered.
	 */
	protected static function apply_categories( array $query_args, string $value ): array {
		$tokens = array_map( 'trim', explode( ',', $value ) );

		// "All Categories" is the absence of a filter, not a filter matching everything.
		if ( in_array( self::META_ALL, $tokens, true ) ) {
			return $query_args;
		}

		$ids = wp_parse_id_list( $tokens );

		if ( in_array( self::META_CURRENT, $tokens, true ) ) {
			$ids = array_merge( $ids, self::current_category_ids() );
		}

		$ids = array_values(
			array_unique( array_filter( $ids, static fn( int $id ): bool => $id > 0 ) )
		);

		if ( count( $ids ) > 0 ) {
			$query_args['cat'] = implode( ',', $ids );
		}

		return $query_args;
	}

	/**
	 * The categories the page being viewed is about.
	 *
	 * A category archive is about itself; a single post is about the categories it is in.
	 * Anywhere else — a page, the builder canvas, a REST request for more posts — there is no
	 * current category, and an empty list leaves the selection with nothing to add.
	 *
	 * @since 5.0.0
	 *
	 * @return array<int, int> Category ids.
	 */
	protected static function current_category_ids(): array {
		$queried = get_queried_object();

		if ( $queried instanceof WP_Term && 'category' === $queried->taxonomy ) {
			return array( (int) $queried->term_id );
		}

		if ( $queried instanceof WP_Post ) {
			$ids = wp_get_post_categories( $queried->ID, array( 'fields' => 'ids' ) );

			return is_wp_error( $ids ) ? array() : array_map( 'intval', (array) $ids );
		}

		return array();
	}
}
