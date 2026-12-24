<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Everest Forms Collection
 *
 * Handles the retrieval and processing of Everest Forms forms.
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
 * Everest Forms Collection
 *
 * @since 5.0.0
 */
class Everest_Forms extends Collection {

	/**
	 * Get Everest Forms forms.
	 *
	 * @since 5.0.0
	 *
	 * @param string $collection The type of data to collect ('id' or 'title').
	 *
	 * @return array<string, string> An array of Everest Forms forms data.
	 */
	public function get_forms( string $collection ): array {
		// Check if Everest Forms is active.
		if ( ! defined( 'EVF_VERSION' ) ) {
			return array();
		}

		/*
		 * Everest Forms registers `everest_form` with `'public' => false`, so its posts are
		 * only returned when the post type is named explicitly and the status asked for.
		 * `includes/class-evf-post-types.php` publishes a form as `publish` and keeps drafts
		 * out of the builder, which is what a styler should offer too.
		 */
		$forms = get_posts(
			array(
				'post_type'        => 'everest_form',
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
	 * Get the ID of an Everest Forms form.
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
	 * Get the title of an Everest Forms form.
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
