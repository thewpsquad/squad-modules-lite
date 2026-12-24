<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Collection Filter trait for filtering arrays with callbacks.
 *
 * @since   3.4.5
 * @package DiviSquad
 */

namespace DiviSquad\Core\Traits;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use Throwable;

/**
 * Collection Filter trait.
 *
 * Provides functionality to filter collections (modules, extensions, etc.)
 * using callback functions. This trait centralizes the duplicate filter logic
 * that was previously present in both Modules and Extensions classes.
 *
 * @since   3.4.5
 * @package DiviSquad
 */
trait Collection_Filter {

	/**
	 * Filter items in a collection based on callback
	 *
	 * This method provides a safe wrapper around array_filter that includes
	 * error handling and allows filtering with custom callback functions.
	 *
	 * @since 3.4.5
	 *
	 * Key-agnostic on purpose: the registries that use this are lists, while other callers pass
	 * maps, and `array_filter()` preserves whichever keys it was given.
	 *
	 * @param array<array-key, mixed> $collection The collection to filter.
	 * @param callable                $callback   Function to filter items.
	 *
	 * @return array<array-key, mixed> Filtered collection.
	 */
	protected function filter_collection( array $collection, callable $callback ): array {
		$filtered = array();

		// Catch PER ITEM, not around the whole array_filter: a single throwing callback
		// must skip only that item, never collapse the entire collection to [] (which
		// would silently disable every module/extension the caller was filtering).
		foreach ( $collection as $key => $item ) {
			try {
				if ( $callback( $item, $key ) ) {
					$filtered[ $key ] = $item;
				}
			} catch ( Throwable $e ) {
				if ( function_exists( 'divi_squad' ) ) {
					divi_squad()->log_error( $e, 'Failed to filter collection item', false );
				}
			}
		}

		return $filtered;
	}

	/**
	 * Collapse a registry to one entry per `name`, keeping the implemented one.
	 *
	 * Both registries are built by `array_merge()` inside a filter, so every plugin that
	 * hooks it appends its own entries and nothing reconciles the result. Lite declares an
	 * upsell stub for each premium feature and Pro appends the real entry under the same
	 * `name`, so with Pro active the list carried `Popup_Maker`, `Display_Conditions` and
	 * `Scheduled_Content` twice — visible to users on the extensions screen.
	 *
	 * The stub exists only to advertise the feature while Pro is absent, so a real
	 * implementation always wins. "Real" means the entry carries at least one non-empty
	 * class under `classes` — that covers a Divi 5 only module, which has
	 * `root_block_class` and no `root_class`.
	 *
	 * Order is the first occurrence's: the winning payload takes the loser's position when
	 * it registered later, so activating Pro does not reshuffle the list. Between two
	 * entries that are equally implemented the first registration wins, which keeps this
	 * deterministic rather than dependent on plugin load order.
	 *
	 * Entries without a usable string `name` cannot be deduped and are kept as they are.
	 * Anything that is not an array at all is dropped — a registry entry that cannot be
	 * read is unusable to every consumer downstream.
	 *
	 * @since 5.0.1
	 *
	 * @param array<array-key, mixed> $collection Raw registry, as collected from the filter.
	 *
	 * @return array<int, array<string, mixed>> Deduped registry, re-indexed.
	 */
	protected function dedupe_by_name( array $collection ): array {
		$deduped   = array();
		$positions = array();

		foreach ( $collection as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$name = $item['name'] ?? null;

			if ( ! is_string( $name ) || '' === $name ) {
				$deduped[] = $item;
				continue;
			}

			if ( ! isset( $positions[ $name ] ) ) {
				$positions[ $name ] = count( $deduped );
				$deduped[]          = $item;
				continue;
			}

			$position = $positions[ $name ];
			$incumbent = $deduped[ $position ];

			// Only an implemented entry may displace one already held.
			if ( ! $this->is_implemented_entry( $incumbent ) && $this->is_implemented_entry( $item ) ) {
				$deduped[ $position ] = $item;
			}
		}

		return $deduped;
	}

	/**
	 * Whether a registry entry points at a class that can actually be loaded.
	 *
	 * @since 5.0.1
	 *
	 * @param mixed $item Registry entry.
	 *
	 * @return bool True when at least one non-empty class is declared.
	 */
	protected function is_implemented_entry( $item ): bool {
		if ( ! is_array( $item ) || ! isset( $item['classes'] ) || ! is_array( $item['classes'] ) ) {
			return false;
		}

		foreach ( $item['classes'] as $class_name ) {
			if ( is_string( $class_name ) && '' !== $class_name ) {
				return true;
			}
		}

		return false;
	}
}
