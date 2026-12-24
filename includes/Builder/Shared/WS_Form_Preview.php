<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Static preview markup for a WS Form form.
 *
 * WS Form is the only styled plugin that renders **nothing** server-side. Its shortcode returns
 * a 196-byte empty element and its own JavaScript builds the form in the browser:
 *
 *     <form action="…/ws-form/v1/submit" class="wsf-form wsf-form-canvas"
 *           id="ws-form-1" data-id="1" method="POST"></form>
 *
 * That is fine on a published page — the script runs and the styler's CSS applies to what it
 * builds — but a builder canvas showing an empty box has nothing to style, and the design suite
 * records every group as unmeasurable.
 *
 * Ninja Forms, the other JS-driven styler, prints its field definitions as an inline script
 * inside the shortcode's own output, so its preview is reconstructed from that payload. WS Form
 * carries no payload anywhere in the returned markup — only a form id — so the definition is read
 * here from WS Form's own PHP (`WS_Form_Form::db_read()`) and turned into static markup.
 *
 * **Reconstructed, not executed.** Calling WS Form's public `wsf_form_init()` in the canvas would
 * be shorter and does work, but it boots a live form app inside the authoring surface — real
 * validation, real submit handlers, real network calls — which is not what a styler wants. The
 * house rule is to recreate; this recreates.
 *
 * The markup mirrors what WS Form's own renderer produces, taken from its framework masks in
 * `includes/frameworks/class-ws-form-framework-ws-form.php` and verified against a rendered form.
 * Only the classes the styler's design groups target are reproduced; the `data-init-*` and ARIA
 * wiring its script adds is deliberately left out, because nothing styles it and copying it would
 * imply the preview is interactive.
 *
 * @since   5.0.1
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Shared;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use Throwable;
use WS_Form_Form;
use function esc_attr;
use function esc_html;
use function esc_html__;
use function sprintf;

/**
 * Builds static preview markup for a WS Form form.
 *
 * @since 5.0.1
 */
class WS_Form_Preview {

	/**
	 * Field types that carry no visible control of their own.
	 *
	 * WS Form uses these to lay a form out rather than to collect anything, so a preview that
	 * drew them would show furniture the published form does not.
	 *
	 * @since 5.0.1
	 * @var array<int, string>
	 */
	protected const LAYOUT_TYPES = array( 'divider', 'html', 'message', 'hidden' );

	/**
	 * Build the preview markup for a form.
	 *
	 * @since 5.0.1
	 *
	 * @param string $form_id The WS Form form id.
	 *
	 * @return string Markup, or '' when the form cannot be read.
	 */
	public static function render( string $form_id ): string {
		$form = static::read_form( $form_id );

		if ( null === $form ) {
			return '';
		}

		$sections = static::render_groups( $form, (int) $form_id );

		if ( '' === $sections ) {
			return '';
		}

		/*
		 * `data-wsf-rendered` is what keeps this a reconstruction.
		 *
		 * WS Form's public script is on the builder page — the styler asks for it, so the
		 * canvas has the plugin's own stylesheet — and its `wsf_form_init()` claims every
		 * `.wsf-form` it finds, including one React has just injected. Measured: without this
		 * attribute the canvas ended up showing a live WS Form app built over this markup,
		 * carrying its own wrapper ids and `data-init-*` wiring.
		 *
		 * `wsf_form_init()` skips a form already marked rendered unless it is called with
		 * `force_reload`, which WS Form's own boot does not do. The class has to stay — every
		 * design group selects through it.
		 */
		return sprintf(
			'<form class="wsf-form wsf-form-canvas" id="ws-form-%1$s" data-id="%1$s" method="POST" data-wsf-rendered>%2$s</form>',
			esc_attr( $form_id ),
			$sections
		);
	}

	/**
	 * Read a form definition through WS Form's own API.
	 *
	 * `db_read()` checks the `read_form` capability, which a builder user has and a visitor does
	 * not. That is the correct gate: this markup is only ever shown in an authoring canvas.
	 *
	 * @since 5.0.1
	 *
	 * @param string $form_id The WS Form form id.
	 *
	 * @return object|null The form object, or null when it cannot be read.
	 */
	protected static function read_form( string $form_id ) {
		if ( ! class_exists( WS_Form_Form::class ) || '' === $form_id ) {
			return null;
		}

		try {
			$form     = new WS_Form_Form();
			$form->id = (int) $form_id;

			$object = $form->db_read( true, true );

			return is_object( $object ) ? $object : null;
		} catch ( Throwable $e ) {
			// WS Form throws rather than returning an error when the capability check fails.
			divi_squad()->log_error( $e, 'Failed to read the WS Form form for a preview', false );

			return null;
		}
	}

	/**
	 * Render every group's sections.
	 *
	 * @since 5.0.1
	 *
	 * @param object $form    The form object.
	 * @param int    $form_id The form id, for element ids.
	 *
	 * @return string
	 */
	protected static function render_groups( object $form, int $form_id ): string {
		$html = '';

		foreach ( (array) ( $form->groups ?? array() ) as $group ) {
			$sections = '';

			foreach ( (array) ( $group->sections ?? array() ) as $section ) {
				$fields = '';

				foreach ( (array) ( $section->fields ?? array() ) as $field ) {
					$fields .= static::render_field( $field, $form_id );
				}

				if ( '' === $fields ) {
					continue;
				}

				$sections .= sprintf(
					'<fieldset class="wsf-extra-small-12 wsf-tile wsf-section"><div class="wsf-grid wsf-fields">%s</div></fieldset>',
					$fields
				);
			}

			if ( '' === $sections ) {
				continue;
			}

			$html .= sprintf( '<div class="wsf-grid wsf-sections">%s</div>', $sections );
		}

		return $html;
	}

	/**
	 * Render one field.
	 *
	 * @since 5.0.1
	 *
	 * @param object $field   The field object.
	 * @param int    $form_id The form id, for element ids.
	 *
	 * @return string
	 */
	protected static function render_field( object $field, int $form_id ): string {
		$type = (string) ( $field->type ?? '' );

		if ( '' === $type || in_array( $type, static::LAYOUT_TYPES, true ) ) {
			return '';
		}

		$field_id = (int) ( $field->id ?? 0 );
		$label    = (string) ( $field->label ?? '' );
		$required = 'on' === (string) ( $field->meta->required ?? '' );
		$help     = (string) ( $field->meta->help ?? '' );
		$dom_id   = sprintf( 'wsf-%d-field-%d', $form_id, $field_id );

		if ( 'submit' === $type ) {
			return sprintf(
				'<div class="wsf-extra-small-12 wsf-tile wsf-field-wrapper wsf-bottom" data-type="submit"><button type="submit" id="%1$s" class="wsf-button wsf-button-full wsf-button-primary">%2$s</button></div>',
				esc_attr( $dom_id ),
				esc_html( '' !== $label ? $label : esc_html__( 'Submit', 'squad-modules-for-divi' ) )
			);
		}

		// A checkbox and a radio put the label after the control, inside a row wrapper.
		if ( in_array( $type, array( 'checkbox', 'radio' ), true ) ) {
			return sprintf(
				'<div class="wsf-extra-small-12 wsf-tile wsf-field-wrapper" data-type="%1$s"><div><div data-row-checkbox data-row-id="1"><input type="%1$s" id="%2$s" class="wsf-field"%3$s />%4$s%5$s</div></div></div>',
				esc_attr( $type ),
				esc_attr( $dom_id ),
				$required ? ' required' : '',
				static::render_label( $dom_id, $label, $required ),
				static::render_invalid_feedback( $required )
			);
		}

		return sprintf(
			'<div class="wsf-extra-small-12 wsf-tile wsf-field-wrapper" data-type="%1$s">%2$s%3$s%4$s%5$s</div>',
			esc_attr( $type ),
			static::render_label( $dom_id, $label, $required ),
			static::render_control( $type, $dom_id, $field, $required ),
			static::render_help( $help ),
			static::render_invalid_feedback( $required )
		);
	}

	/**
	 * Render a field's label.
	 *
	 * @since 5.0.1
	 *
	 * @param string $dom_id   The control's element id.
	 * @param string $label    The label text.
	 * @param bool   $required Whether the field is required.
	 *
	 * @return string
	 */
	protected static function render_label( string $dom_id, string $label, bool $required ): string {
		if ( '' === $label ) {
			return '';
		}

		return sprintf(
			'<label for="%1$s" class="wsf-label">%2$s%3$s</label>',
			esc_attr( $dom_id ),
			esc_html( $label ),
			$required ? ' <span class="wsf-required-wrapper"> <strong class="wsf-text-danger">*</strong></span>' : ''
		);
	}

	/**
	 * Render the control itself.
	 *
	 * Every WS Form control carries `wsf-field`, whatever its tag — verified on `input`,
	 * `textarea`, `select` and `checkbox` — so the Field group reaches all of them.
	 *
	 * @since 5.0.1
	 *
	 * @param string $type     The WS Form field type.
	 * @param string $dom_id   The control's element id.
	 * @param object $field    The field object, for a select's options.
	 * @param bool   $required Whether the field is required.
	 *
	 * @return string
	 */
	protected static function render_control( string $type, string $dom_id, object $field, bool $required ): string {
		$req         = $required ? ' required' : '';
		$placeholder = (string) ( $field->meta->placeholder ?? '' );
		$placeholder = '' !== $placeholder ? sprintf( ' placeholder="%s"', esc_attr( $placeholder ) ) : '';

		if ( 'textarea' === $type ) {
			return sprintf(
				'<textarea id="%1$s" class="wsf-field" rows="4"%2$s%3$s></textarea>',
				esc_attr( $dom_id ),
				$placeholder,
				$req
			);
		}

		if ( 'select' === $type ) {
			$options = '';

			foreach ( (array) ( $field->meta->data_grid_select->groups[0]->rows ?? array() ) as $row ) {
				$text = (string) ( $row->data[1] ?? '' );

				if ( '' === $text ) {
					continue;
				}

				$options .= sprintf( '<option>%s</option>', esc_html( $text ) );
			}

			// A select with no readable options still has to draw as a select, or the Select
			// Field group has nothing to measure.
			if ( '' === $options ) {
				$options = sprintf( '<option>%s</option>', esc_html__( 'Choose an option', 'squad-modules-for-divi' ) );
			}

			return sprintf(
				'<select id="%1$s" class="wsf-field"%2$s>%3$s</select>',
				esc_attr( $dom_id ),
				$req,
				$options
			);
		}

		// WS Form's remaining types are all `input` variants; an unknown one degrades to text
		// rather than disappearing from the preview.
		$input_types = array( 'text', 'email', 'tel', 'url', 'number', 'password', 'date', 'time', 'color', 'range', 'file' );
		$input_type  = in_array( $type, $input_types, true ) ? $type : 'text';

		return sprintf(
			'<input type="%1$s" id="%2$s" class="wsf-field" value=""%3$s%4$s />',
			esc_attr( $input_type ),
			esc_attr( $dom_id ),
			$placeholder,
			$req
		);
	}

	/**
	 * Render a field's help text.
	 *
	 * @since 5.0.1
	 *
	 * @param string $help The help text.
	 *
	 * @return string
	 */
	protected static function render_help( string $help ): string {
		if ( '' === $help ) {
			return '';
		}

		return sprintf( '<small class="wsf-help wsf-help-post">%s</small>', esc_html( $help ) );
	}

	/**
	 * Render the per-field validation message.
	 *
	 * Always drawn, and always hidden the way WS Form draws it. The Field Validation Message
	 * group needs an element to style, and `aria-hidden` keeps it out of the accessibility tree
	 * exactly as the real form does.
	 *
	 * @since 5.0.1
	 *
	 * @param bool $required Whether the field is required.
	 *
	 * @return string
	 */
	protected static function render_invalid_feedback( bool $required ): string {
		$message = $required
			? esc_html__( 'This field is required.', 'squad-modules-for-divi' )
			: esc_html__( 'Please check this field.', 'squad-modules-for-divi' );

		return sprintf( '<div class="wsf-invalid-feedback" aria-hidden="true">%s</div>', $message );
	}
}
