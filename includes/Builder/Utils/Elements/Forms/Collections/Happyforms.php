<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Happyforms Collection
 *
 * Handles the retrieval and processing of Happyforms forms.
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
 * Happyforms Collection
 *
 * @since 5.0.0
 */
class Happyforms extends Collection {

	/**
	 * Get Happyforms forms.
	 *
	 * @since 5.0.0
	 *
	 * @param string $collection The type of data to collect ('id' or 'title').
	 *
	 * @return array<string, string> An array of Happyforms forms data.
	 */
	public function get_forms( string $collection ): array {
		// Check if Happyforms is active.
		if ( ! defined( 'HAPPYFORMS_VERSION' ) ) {
			return array();
		}

		/*
		 * The post type is `happyform`, singular — `class-form-controller.php` sets
		 * `public $post_type = 'happyform'` and registers it non-public, so its posts are only
		 * returned when the type is named explicitly.
		 */
		$forms = get_posts(
			array(
				'post_type'        => 'happyform',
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
	 * Get the ID of a Happyforms form.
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
	 * Get the title of a Happyforms form.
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
