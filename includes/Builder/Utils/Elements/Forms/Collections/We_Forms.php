<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Collection for weForms
 *
 * Handles the retrieval and processing of weForms forms.
 *
 * @since   5.0.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Utils\Elements\Forms\Collections;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use DiviSquad\Builder\Utils\Elements\Forms\Collection;
use WP_Post;
use function get_posts;

/**
 * Collection for weForms
 *
 * @since 5.0.0
 */
class We_Forms extends Collection {

	/**
	 * Get weForms forms.
	 *
	 * @since 5.0.0
	 *
	 * @param string $collection The type of data to collect ('id' or 'title').
	 *
	 * @return array<string, string> An array of weForms forms data.
	 */
	public function get_forms( string $collection ): array {
		// Check if weForms is active.
		if ( ! defined( 'WEFORMS_VERSION' ) ) {
			return array();
		}

		/*
		 * The post type is `wpuf_contact_form`, inherited from WP User Frontend, which weForms
		 * is built on (`includes/admin/class-admin.php`). It is registered non-public, so its
		 * posts are only returned when the type is named explicitly.
		 */
		$forms = get_posts(
			array(
				'post_type'        => 'wpuf_contact_form',
				'post_status'      => 'publish',
				'numberposts'      => - 1,
				'suppress_filters' => false,
			)
		);

		if ( 0 === count( $forms ) ) {
			return array();
		}

		return $this->process_form_data( $forms, $collection );
	}

	/**
	 * Get the ID of a weForms form.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed $form The form object.
	 *
	 * @return int The form ID.
	 */
	protected function get_form_id( $form ): int {
		if ( ! $form instanceof WP_Post ) {
			return 0;
		}

		return $form->ID;
	}

	/**
	 * Get the title of a weForms form.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed $form The form object.
	 *
	 * @return string The form title.
	 */
	protected function get_form_title( $form ): string {
		if ( ! $form instanceof WP_Post ) {
			return '';
		}

		return $form->post_title;
	}
}
