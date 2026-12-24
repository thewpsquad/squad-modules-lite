<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Fluent Forms Collection
 *
 * Handles the retrieval and processing of Fluent Forms.
 *
 * @since   3.1.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Utils\Elements\Forms\Collections;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use DiviSquad\Builder\Utils\Elements\Forms\Collection;

/**
 * Fluent Forms Collection
 *
 * Handles the retrieval and processing of Fluent Forms.
 *
 * @since   3.1.0
 * @package DiviSquad
 */
class Fluent_Forms extends Collection {

	/**
	 * Get Fluent Forms.
	 *
	 * @param string $collection The type of data to collect ('id' or 'title').
	 *
	 * @return array<string, string> An array of Fluent Forms data.
	 */
	public function get_forms( string $collection ): array {
		global $wpdb;

		$forms = array();

		// Check if Fluent Forms is active.
		if ( ! defined( 'FLUENTFORM' ) ) {
			return $forms;
		}

		/*
		 * Fluent Forms keeps its forms in a table of its own rather than as posts, so there
		 * is no WordPress API to ask here. Repeat reads are already prevented a layer up —
		 * `Forms::get_forms_by()` holds the result per form type for the request — so this
		 * is deliberately left uncached rather than gaining a cache of its own, which would
		 * only add a second copy to keep in step. A longer-lived cache would be worse
		 * still: Fluent Forms offers no hook to invalidate on, so a newly created form
		 * would stay missing from the picker until the entry expired.
		 */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Fluent Forms exposes no API for this, the only interpolation is the site's own table prefix, and the caller caches the result for the request.
		$result = $wpdb->get_results( "SELECT id, title FROM {$wpdb->prefix}fluentform_forms" );

		if ( ! is_array( $result ) || 0 === count( $result ) ) {
			return $forms;
		}

		return $this->process_form_data( $result, $collection );
	}

	/**
	 * Get the ID of a Fluent Form.
	 *
	 * @param mixed $form The form object.
	 *
	 * @return int The form ID.
	 */
	protected function get_form_id( $form ): int {
		if ( is_object( $form ) && property_exists( $form, 'id' ) ) {
			return (int) $form->id;
		}

		return 0;
	}

	/**
	 * Get the title of a Fluent Form.
	 *
	 * @param mixed $form The form object.
	 *
	 * @return string The form title.
	 */
	protected function get_form_title( $form ): string {
		if ( is_object( $form ) && property_exists( $form, 'title' ) ) {
			return (string) $form->title;
		}

		return '';
	}
}
