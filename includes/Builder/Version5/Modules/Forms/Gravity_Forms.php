<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Gravity Forms Styler Module (Divi 5 / Block API).
 *
 * Native Divi 5 form-styler for Gravity Forms. Embeds the selected Gravity form via the
 * `gravity_form()` function and lets Divi style the form, fields, labels, placeholder,
 * checkbox/radio, submit button and messages through the declarative style groups in
 * `module.json`.
 *
 * @since   3.4.0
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

use DiviSquad\Builder\Version5\Abstracts\Form_Styler;
use function esc_html__;
use function gravity_form;

/**
 * Gravity Forms Styler module class.
 *
 * @since 3.4.0
 */
class Gravity_Forms extends Form_Styler {

	/**
	 * Relative path to the generated module.json metadata folder.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_metadata_folder_path(): string {
		return '/build/divi-builder-5/modules-json/gravity-forms/';
	}

	/**
	 * Root CSS classname applied to the Gravity Forms styler wrapper.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_root_classname(): string {
		return 'disq_form_styler_gravity_forms';
	}

	/**
	 * {@inheritdoc}
	 *
	 * Gravity Forms styles five button elements, not just the submit button — multi-page
	 * forms add next/previous, draft saving adds save-and-continue, and file fields add
	 * their own upload button. Divi core lists the same five on `divi/gravity-forms`.
	 *
	 * @since 5.0.0
	 *
	 * @return array<int, string>
	 */
	protected static function get_button_attr_names(): array {
		return array( 'submitButton', 'nextButton', 'previousButton', 'saveButton', 'fileUploadButton' );
	}

	/**
	 * The Squad forms-element type key.
	 *
	 * @since 3.4.0
	 *
	 * @return string
	 */
	protected static function get_form_type(): string {
		return 'gravity_forms';
	}

	/**
	 * Whether Gravity Forms is active.
	 *
	 * @since 3.4.0
	 *
	 * @return bool
	 */
	protected static function is_form_plugin_active(): bool {
		return function_exists( 'gravity_form' );
	}

	/**
	 * The colour of a label beside a checked choice, and the footer's own spacing.
	 *
	 * Two things Divi cannot express as decorations. A checked label is a state of an element
	 * rather than an element, and the footer's spacing is driven by Gravity Forms' own custom
	 * properties — the same reason the field grid's gaps are written that way.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $args The style arguments Divi passed.
	 *
	 * @return array<int, mixed>
	 */
	protected static function get_checked_and_footer_styles( array $args ): array {
		$attrs    = (array) ( $args['attrs'] ?? array() );
		$elements = $args['elements'];
		$order    = $args['orderClass'];
		$styles   = array();

		$choice = $attrs['checkboxRadio']['innerContent'] ?? array();

		if ( array() !== (array) $choice ) {
			$styles[] = $elements->style(
				array(
					'attrName'   => 'checkboxRadio',
					'styleProps' => array(
						'advancedStyles' => array(
							array(
								'componentName' => 'divi/common',
								'props'         => array(
									'selector'            => "{$order} .gform_wrapper .gfield_checkbox .gchoice > input:checked + label, {$order} .gform_wrapper .gfield_radio .gchoice > input:checked + label",
									'attr'                => $choice,
									'declarationFunction' => static function ( $params ) {
										$value  = (array) ( $params['attrValue'] ?? array() );
										$colour = static::sanitize_accent_colour( (string) ( $value['checkedColor'] ?? '' ) );

										return '' === $colour ? '' : "color:{$colour};";
									},
								),
							),
						),
					),
				)
			);
		}

		$footer = $attrs['formFooter']['innerContent'] ?? array();

		if ( array() !== (array) $footer ) {
			$styles[] = $elements->style(
				array(
					'attrName'   => 'formFooter',
					'styleProps' => array(
						'advancedStyles' => array(
							array(
								'componentName' => 'divi/common',
								'props'         => array(
									'selector'            => "{$order} .gform_wrapper .gform_footer",
									'attr'                => $footer,
									'declarationFunction' => static function ( $params ) {
										$value        = (array) ( $params['attrValue'] ?? array() );
										$declarations = '';
										$start        = self::sanitize_gap( (string) ( $value['marginStart'] ?? '' ) );
										$end          = self::sanitize_gap( (string) ( $value['marginEnd'] ?? '' ) );

										if ( '' !== $start ) {
											$declarations .= "--gf-form-footer-margin-y-start:{$start};";
										}

										if ( '' !== $end ) {
											$declarations .= "--gf-form-footer-margin-y-end:{$end};";
										}

										return $declarations;
									},
								),
							),
						),
					),
				)
			);
		}

		return $styles;
	}

	/**
	 * The field grid's gaps, written as Gravity Forms' own custom properties.
	 *
	 * Gravity Forms lays its fields out in a CSS grid and takes the spacing from
	 * `--gf-form-gap-x` and `--gf-form-gap-y`, which it sets itself. A margin on the fields
	 * cannot move them apart, so overriding those properties is the only thing that works —
	 * which is what the classic builder has always done, and what Divi 5 had no counterpart
	 * for until now.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $args The style arguments Divi passed.
	 *
	 * @return array<int, mixed> One declaration, or none when neither gap is set.
	 */
	protected static function get_additional_styles( array $args ): array {
		$attrs    = (array) ( $args['attrs'] ?? array() );
		$elements = $args['elements'];
		$content  = $attrs['fieldsWrapper']['innerContent'] ?? array();

		// The base's own declarations come first: this adds to them rather than replacing them,
		// which is what returning only the gaps here would have done.
		$styles = parent::get_additional_styles( $args );

		// The checked label and the footer are their own settings, so they are added before the
		// grid gaps are considered. Returning early on an unset gap took both with it: a checked
		// colour on its own did nothing unless a gap happened to be filled in too.
		$styles = array_merge( $styles, static::get_checked_and_footer_styles( $args ) );

		if ( array() === (array) $content ) {
			return $styles;
		}

		return array_merge(
			$styles,
			array(
				$elements->style(
					array(
						'attrName'   => 'fieldsWrapper',
						'styleProps' => array(
							'advancedStyles' => array(
								array(
									'componentName' => 'divi/common',
									'props'         => array(
										'selector'            => "{$args['orderClass']} .gform_wrapper .gform_fields",
										'attr'                => $content,
										'declarationFunction' => static function ( $params ) {
											$value        = (array) ( $params['attrValue'] ?? array() );
											$declarations = array();
											$column       = self::sanitize_gap( (string) ( $value['columnGap'] ?? '' ) );
											$row          = self::sanitize_gap( (string) ( $value['rowGap'] ?? '' ) );

											if ( '' !== $column ) {
												$declarations[] = "--gf-form-gap-x:{$column};";
											}

											if ( '' !== $row ) {
												$declarations[] = "--gf-form-gap-y:{$row};";
											}

											return implode( '', $declarations );
										},
									),
								),
							),
						),
					)
				),
			)
		);
	}

	/**
	 * A gap as a CSS length, or an empty string when there is nothing safe to write.
	 *
	 * A range field stores whatever the author typed, which may carry a unit or none at all.
	 * A bare number is treated as pixels, matching the classic builder; anything that is not
	 * a length is dropped rather than interpolated into a stylesheet.
	 *
	 * @since 5.0.0
	 *
	 * @param string $value The stored value.
	 *
	 * @return string A CSS length, or an empty string.
	 */
	protected static function sanitize_gap( string $value ): string {
		$raw = trim( $value );

		if ( '' === $raw ) {
			return '';
		}

		if ( 1 === preg_match( '/^\d+(\.\d+)?$/', $raw ) ) {
			return "{$raw}px";
		}

		return 1 === preg_match( '/^\d+(\.\d+)?(px|em|rem|%|vh|vw|ch)$/', $raw ) ? $raw : '';
	}

	/**
	 * Render the Gravity Forms form HTML for the given form id.
	 *
	 * Gravity Forms is embedded through its `gravity_form()` function rather than a
	 * shortcode. Output is buffered so the returned markup can be wrapped by the module.
	 *
	 * @since 3.4.0
	 *
	 * @param string               $form_id Raw Gravity Forms form id.
	 * @param array<string, mixed> $inner   Form-group inner-content values.
	 *
	 * @return string
	 */
	protected static function get_form_html( string $form_id, array $inner ): string {
		if ( ! function_exists( 'gravity_form' ) ) {
			return '';
		}

		$display_title       = 'on' === ( $inner['formTitle'] ?? 'off' );
		$display_description = 'on' === ( $inner['formDescription'] ?? 'off' );
		$use_ajax            = 'on' === ( $inner['formAjax'] ?? 'off' );

		/*
		 * The eighth argument is `$echo`. Passing false makes gravity_form() return the
		 * markup through GFForms::get_form() instead of printing it, so no output buffer
		 * is needed. This module previously printed the form and captured it with
		 * ob_start()/ob_get_clean(), which is the only place any form styler buffered
		 * output, and it broke the Visual Builder.
		 *
		 * Divi 5 renders modules inside a REST request. If gravity_form() threw — a
		 * missing or corrupt form, a fatal in an add-on's field rendering — the buffer
		 * opened by ob_start() was never closed, because the throw unwound past
		 * ob_get_clean() into the catch in Form_Styler::render_callback(). That catch
		 * logged the error and returned an empty string, so the module looked handled
		 * while an unbalanced buffer was still open. Whatever Gravity Forms had already
		 * printed then leaked into the REST response body, the builder could not parse
		 * the JSON, and it showed "Oops! An Error Has Occurred. This content could not
		 * be displayed."
		 *
		 * Returning the markup removes the buffer, so a throw inside Gravity Forms is
		 * now caught and logged without corrupting the response. The Divi 4 module has
		 * always passed false here; this brings Divi 5 in line with it.
		 *
		 * @see gravityforms.php gravity_form() — `if ( ! $echo ) { return GFForms::get_form( … ); }`
		 */
		return (string) gravity_form( $form_id, $display_title, $display_description, false, null, $use_ajax, 0, false );
	}

	/**
	 * Render Gravity Forms validation (error) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Validation preview markup.
	 */
	protected static function render_preview_validation_messages(): string {
		return sprintf(
			'<div class="gform_validation_errors" data-js="gform-focus-validation-error" autofocus><h2 class="gform_submission_error"><span class="gform-icon gform-icon--circle-error"></span>%1$s</h2></div><div class="gfield_description validation_message gfield_validation_message">%2$s</div>',
			esc_html__( 'There was a problem with your submission. Please review the fields below.', 'squad-modules-for-divi' ),
			esc_html__( 'This field is required.', 'squad-modules-for-divi' )
		);
	}

	/**
	 * Render Gravity Forms confirmation (success) preview markup for the Visual Builder.
	 *
	 * @since 4.6.2
	 *
	 * @return string Confirmation preview markup.
	 */
	protected static function render_preview_confirmation_message(): string {
		return sprintf(
			'<div class="gform_confirmation_wrapper"><div class="gform_confirmation_message">%s</div></div>',
			esc_html__( 'Thanks for contacting us! We will get in touch with you shortly.', 'squad-modules-for-divi' )
		);
	}
}
