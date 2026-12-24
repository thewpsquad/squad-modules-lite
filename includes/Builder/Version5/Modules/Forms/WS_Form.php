<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Styler module for WS Form (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for WS Form. Embeds the selected form via its shortcode and lets
 * Divi style the form, fields, labels, description, placeholder, checkbox/radio, submit button
 * and messages through the declarative style groups in `module.json`.
 *
 * @since   5.0.1
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Version5\Modules\Forms;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

if ( ! class_exists( 'ET\Builder\Packages\Module\Module' ) ) {
	return;
}

use DiviSquad\Builder\Shared\WS_Form_Preview;
use DiviSquad\Builder\Version5\Abstracts\Form_Styler;
use Throwable;
use function apply_filters;
use function do_action;
use function do_shortcode;
use function esc_attr;
use function esc_html__;

/**
 * Styler module class for WS Form.
 *
 * @since 5.0.1
 */
class WS_Form extends Form_Styler {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 5.0.1
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/ws-form/';
	}

	/**
	 * Root CSS classname applied to the WS Form styler wrapper.
	 *
	 * @since 5.0.1
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_ws_form';
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 5.0.1
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'ws_form';
	}

	/**
	 * Whether WS Form is active.
	 *
	 * Covers both editions: WS Form LITE and WS Form PRO define the same constant.
	 *
	 * @since 5.0.1
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return defined( 'WS_FORM_VERSION' );
	}

	/**
	 * Render the WS Form form HTML for the given form id.
	 *
	 * This is the **published page**. `[ws_form]` returns an empty `<form>` element and WS
	 * Form's own script builds the fields into it in the browser, which is why the module's
	 * CSS still applies here: the script has run by the time anyone sees the page.
	 *
	 * The builder canvas cannot wait for that — see {@see static::render_preview()}.
	 *
	 * @since 5.0.1
	 *
	 * @param string               $form_id Raw WS Form form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		/**
		 * Filter the WS Form shortcode used to embed the selected form.
		 *
		 * @since 5.0.1
		 *
		 * @param string $shortcode The WS Form shortcode.
		 * @param string $form_id   The selected form id.
		 */
		$shortcode = apply_filters(
			'divi_squad_ws_form_form_shortcode',
			sprintf( '[ws_form id="%s"]', esc_attr( $form_id ) ),
			$form_id
		);

		return do_shortcode( $shortcode );
	}

	/**
	 * Render the builder preview.
	 *
	 * WS Form is the only styled plugin that renders no fields server-side at all, and unlike
	 * Ninja Forms it carries no field payload in the markup its shortcode returns — only a form
	 * id. So the preview is rebuilt from WS Form's own PHP rather than parsed out of an inline
	 * script, and the shortcode is not used here at all: it would put an empty box on the canvas
	 * with nothing for any design group to style.
	 *
	 * Reconstructed rather than executed. WS Form does expose a public `wsf_form_init()` that
	 * would populate the container, but calling it boots a live form app inside the authoring
	 * surface — validation, submit handlers and network calls included — which is not what a
	 * styler wants on a canvas.
	 *
	 * @since 5.0.1
	 *
	 * @param string               $picker_value The stored form picker value.
	 * @param array<string, mixed> $inner        Optional form-group inner-content values.
	 *
	 * @return string Rendered form markup, or empty string.
	 */
	public static function render_preview( string $picker_value, array $inner = array() ): string {
		try {
			if ( ! static::is_form_plugin_active() ) {
				return '';
			}

			$form_id = static::resolve_form_id( $picker_value );

			if ( '' === $form_id ) {
				return '';
			}

			$html = WS_Form_Preview::render( $form_id );

			/**
			 * Filter the reconstructed WS Form preview markup.
			 *
			 * @since 5.0.1
			 *
			 * @param string $html    The reconstructed preview markup.
			 * @param string $form_id The selected form id.
			 */
			$html = (string) apply_filters( 'divi_squad_ws_form_preview_html', $html, $form_id );

			// Keep the frontend's asset behaviour: the preview is styled by WS Form's own
			// stylesheet as well as ours, and the builder loads it off the same action.
			do_action( 'divi_squad_form_styler_rendered', static::get_form_type(), $form_id );

			return $html;
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to render WS Form form preview' );

			return '';
		}
	}

	/**
	 * Render WS Form validation (error) preview markup for the Visual Builder.
	 *
	 * WS Form writes both from JavaScript, never from PHP. The form-level notice is the
	 * `wsf-alert` mask with its danger modifier; the per-field one is `wsf-invalid-feedback`,
	 * which the reconstructed preview already draws against every field.
	 *
	 * @since 5.0.1
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<div class="wsf-alert wsf-alert-danger"><span class="wsf-text-danger">%s</span></div>',
			esc_html__( 'Please correct the errors above and try again.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render WS Form confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 5.0.1
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<div class="wsf-alert wsf-alert-success"><span class="wsf-text-success">%s</span></div>',
			esc_html__( 'Your form has been submitted successfully.', 'squad-modules-for-divi' )
		);
	}
}
