<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Collection for WS Form
 *
 * Handles the retrieval and processing of WS Form forms.
 *
 * @since   5.0.1
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Utils\Elements\Forms\Collections;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use DiviSquad\Builder\Utils\Elements\Forms\Collection;

/**
 * Collection for WS Form
 *
 * @since 5.0.1
 */
class WS_Form extends Collection {

	/**
	 * Get WS Form forms.
	 *
	 * @since 5.0.1
	 *
	 * @param string $collection The type of data to collect ('id' or 'title').
	 *
	 * @return array<string, string> An array of WS Form forms data.
	 */
	public function get_forms( string $collection ): array {
		global $wpdb;

		$forms = array();

		if ( ! defined( 'WS_FORM_VERSION' ) ) {
			return $forms;
		}

		/*
		 * WS Form keeps its forms in a table of its own rather than as posts, so there is no
		 * WordPress API to ask here — the same situation as Fluent Forms and Formidable.
		 * Repeat reads are already prevented a layer up: `Forms::get_forms_by()` holds the
		 * result per form type for the request.
		 *
		 * Only published forms are offered. WS Form keeps a draft alongside every published
		 * form so the editor can save without going live, and a draft renders nothing on the
		 * frontend — offering one would put a form in the picker that produces an empty
		 * module on the page.
		 */
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WS Form exposes no API for this, the only interpolation is the site's own table prefix, and the caller caches the result for the request.
		$result = $wpdb->get_results( "SELECT id, label FROM {$wpdb->prefix}wsf_form WHERE status = 'publish'" );

		if ( ! is_array( $result ) || 0 === count( $result ) ) {
			return $forms;
		}

		return $this->process_form_data( $result, $collection );
	}

	/**
	 * Get the ID of a WS Form form.
	 *
	 * @since 5.0.1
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
	 * Get the title of a WS Form form.
	 *
	 * WS Form calls the form's name a `label`, not a title.
	 *
	 * @since 5.0.1
	 *
	 * @param mixed $form The form object.
	 *
	 * @return string The form title.
	 */
	protected function get_form_title( $form ): string {
		if ( is_object( $form ) && property_exists( $form, 'label' ) ) {
			return (string) $form->label;
		}

		return '';
	}
}
