<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Form Styler preview REST route.
 *
 * Serves the embedded third-party form's markup to the Visual Builder.
 *
 * A form styler's HTML comes from the form plugin's own PHP — Gravity Forms'
 * `gravity_form()`, Contact Form 7's shortcode, and so on. React cannot reproduce it,
 * so the builder has to ask the server for it. Divi core solves this for every module
 * in the same position with a dedicated REST route: `/video/html`, `/menu/html`,
 * `/sidebar/html`, `/shortcode-module/html`, and `/divi/v1/module-data/blog/posts`
 * for the Blog module, each fetched from the module's `edit.tsx`. This is the same
 * arrangement for the eleven form stylers.
 *
 * @since   5.0.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Rest_API_Routes\Version1\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use DiviSquad\Rest_API_Routes\Base_Route;
use Throwable;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use function current_user_can;
use function sanitize_text_field;

/**
 * Form Styler preview route.
 *
 * @since 5.0.0
 */
class Form_Styler extends Base_Route {

	/**
	 * Form type key => Divi 5 module class that renders it.
	 *
	 * Stated explicitly rather than derived, matching Divi core, whose controllers name
	 * the module they serve outright (`GravityFormsController` checks
	 * `'divi/gravity-forms'`). An unlisted type is rejected before anything is rendered,
	 * so the route cannot be used to invoke arbitrary classes.
	 *
	 * @since 5.0.0
	 *
	 * @var array<string, class-string>
	 */
	private const FORM_MODULES = array(
		'cf7'           => \DiviSquad\Builder\Version5\Modules\Forms\Contact_Form_7::class,
		'wpforms'       => \DiviSquad\Builder\Version5\Modules\Forms\WP_Forms::class,
		'gravity_forms' => \DiviSquad\Builder\Version5\Modules\Forms\Gravity_Forms::class,
		'ninja_forms'   => \DiviSquad\Builder\Version5\Modules\Forms\Ninja_Forms::class,
		'fluent_forms'  => \DiviSquad\Builder\Version5\Modules\Forms\Fluent_Forms::class,
		'forminator'    => \DiviSquad\Builder\Version5\Modules\Forms\Forminator::class,
		'formidable'    => \DiviSquad\Builder\Version5\Modules\Forms\Formidable::class,
		'sureforms'     => \DiviSquad\Builder\Version5\Modules\Forms\Sure_Forms::class,
		'everest_forms' => \DiviSquad\Builder\Version5\Modules\Forms\Everest_Forms::class,
		'happyforms'    => \DiviSquad\Builder\Version5\Modules\Forms\Happyforms::class,
		'weforms'       => \DiviSquad\Builder\Version5\Modules\Forms\We_Forms::class,
		'ws_form'       => \DiviSquad\Builder\Version5\Modules\Forms\WS_Form::class,
	);

	/**
	 * Routes served by this class.
	 *
	 * @since 5.0.0
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public function get_routes(): array {
		$routes = array(
			'/module/form-styler/html' => array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_form_html' ),
					'permission_callback' => array( $this, 'check_builder_permissions' ),
					'args'                => $this->get_form_html_args(),
				),
			),
		);

		/**
		 * Filter the form styler preview REST routes.
		 *
		 * @since 5.0.0
		 *
		 * @param array<string, array<int, array<string, mixed>>> $routes The routes.
		 * @param self                                            $route  The route instance.
		 */
		return apply_filters( 'divi_squad_rest_form_styler_module_rest_routes', $routes, $this );
	}

	/**
	 * Argument schema for the preview request.
	 *
	 * @since 5.0.0
	 *
	 * @return array<string, array<string, mixed>>
	 */
	protected function get_form_html_args(): array {
		/*
		 * `validate_callback` is set explicitly. WordPress enforces `required` on its own,
		 * but it does not apply schema keywords such as `enum` to hand-declared args unless
		 * a validate callback asks for it — without this an unknown `formType` reaches the
		 * handler and is only stopped by its allow-list check, returning 200 instead of 400.
		 */
		return array(
			'formType' => array(
				'type'              => 'string',
				'required'          => true,
				'enum'              => array_keys( self::FORM_MODULES ),
				'validate_callback' => 'rest_validate_request_arg',
				'sanitize_callback' => 'sanitize_key',
			),
			'formId'   => array(
				'type'              => 'string',
				'required'          => true,
				'validate_callback' => 'rest_validate_request_arg',
				'sanitize_callback' => 'sanitize_text_field',
			),

			/*
			 * The rest of the module's form group, as a JSON object.
			 *
			 * `render_preview()` has always accepted these and the route never sent them, so
			 * the builder rendered every form with the form plugin's defaults: a Gravity Forms
			 * title and description switched on in the Content tab appeared on a saved page and
			 * not on the canvas, which also left their two design groups with nothing to style
			 * there.
			 *
			 * Scalars only, each sanitized on the way in. These are display flags and ids, not
			 * markup, and a nested structure would be a shape `get_form_html()` implementations
			 * do not read.
			 */
			'formAttrs' => array(
				'type'              => 'string',
				'required'          => false,
				'default'           => '',
				'validate_callback' => 'rest_validate_request_arg',
			),
		);
	}

	/**
	 * The form group's values, decoded from the request.
	 *
	 * @since 5.0.0
	 *
	 * @param string $raw The raw JSON the builder sent.
	 *
	 * @return array<string, string> Sanitized scalars, keyed by attribute name.
	 */
	protected function decode_form_attrs( string $raw ): array {
		if ( '' === trim( $raw ) ) {
			return array();
		}

		$decoded = json_decode( $raw, true );

		if ( ! is_array( $decoded ) ) {
			return array();
		}

		$values = array();

		foreach ( $decoded as $key => $value ) {
			if ( ! is_scalar( $value ) ) {
				continue;
			}

			$name = (string) $key;

			/*
			 * Not `sanitize_key()`: it lowercases, and these are the module's own camelCase
			 * attribute names — `formTitle` arrived as `formtitle` and matched nothing, so the
			 * preview kept rendering with the form plugin's defaults even once the builder
			 * started sending the values. Unknown names are dropped rather than folded.
			 */
			if ( 1 !== preg_match( '/^[A-Za-z][A-Za-z0-9_]*$/', $name ) ) {
				continue;
			}

			$values[ $name ] = sanitize_text_field( (string) $value );
		}

		return $values;
	}

	/**
	 * Only users who can edit content may ask the server to render a form.
	 *
	 * The Visual Builder is already gated on `edit_posts`, so this matches the surface
	 * that can reach the module at all and keeps the route from rendering forms for
	 * anonymous callers.
	 *
	 * @since 5.0.0
	 *
	 * @return bool
	 */
	public function check_builder_permissions(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Return the embedded form's markup for the builder preview.
	 *
	 * @since 5.0.0
	 *
	 * @param WP_REST_Request $request The request.
	 *
	 * @return WP_REST_Response
	 */
	public function get_form_html( WP_REST_Request $request ): WP_REST_Response {
		$form_type = (string) $request->get_param( 'formType' );
		$form_id   = sanitize_text_field( (string) $request->get_param( 'formId' ) );
		$form_attrs = $this->decode_form_attrs( (string) $request->get_param( 'formAttrs' ) );

		if ( ! isset( self::FORM_MODULES[ $form_type ] ) ) {
			return $this->success_response( array( 'html' => '' ) );
		}

		try {
			$module = self::FORM_MODULES[ $form_type ];
			$html   = $module::render_preview( $form_id, $form_attrs );

			/**
			 * Filter the form markup returned to the Visual Builder.
			 *
			 * @since 5.0.0
			 *
			 * @param string $html      The rendered form markup.
			 * @param string $form_type The form type key.
			 * @param string $form_id   The requested form id.
			 */
			$html = (string) apply_filters( 'divi_squad_form_styler_preview_html', $html, $form_type, $form_id );

			return $this->success_response( array( 'html' => $html ) );
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, sprintf( 'Failed to render %s form preview', $form_type ) );

			// An empty string lets the builder fall back to its placeholder rather than
			// surfacing a REST error over a preview.
			return $this->success_response( array( 'html' => '' ) );
		}
	}
}
