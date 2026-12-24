<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Post Grid Load More REST API
 *
 * This file contains the PostGrid class which handles REST API endpoints
 * for the Post Grid module of Divi Squad.
 *
 * @since   3.0.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Rest_API_Routes\Version1\Modules;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use DiviSquad\Builder\Version4\Modules\Post_Grid as Post_Grid_Module;
use DiviSquad\Core\Supports\Polyfills\Str;
use DiviSquad\Rest_API_Routes\Base_Route;
use DiviSquad\Utils\Sanitization;
use Throwable;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Post Grid REST API Handler
 *
 * Manages REST API endpoints for the Post Grid module, including
 * functionality to load more posts.
 *
 * @since   3.0.0
 * @package DiviSquad
 */
class Post_Grid extends Base_Route {

	/**
	 * Get available routes for the Post Grid Module API.
	 *
	 * Registers REST API endpoints for the post grid functionality.
	 *
	 * @since 3.0.0
	 *
	 * @return array<string, array<int, array<string, list<$this|string>|string>>>
	 */
	public function get_routes(): array {
		$routes = array(
			'/module/post-grid/load-more'       => array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'load_more_posts' ),
					'permission_callback' => array( $this, 'check_load_more_permissions' ),
				),
			),
			'/module/post-grid/load-more-divi5' => array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'load_more_posts_divi5' ),
					'permission_callback' => array( $this, 'check_load_more_permissions' ),
				),
			),

			/*
			 * One route per module, matching Divi core — which ships a separate controller
			 * for Menu and Fullwidth Menu even though the two are byte-identical apart from
			 * a docblock. The handler is shared here rather than copied, and each route
			 * decides its own item wrapper: a carousel always renders `div.swiper-slide`,
			 * so that is the server's business, not something the client asks for.
			 */
			'/module/post-grid/preview'         => array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'render_post_grid_preview' ),
					// Deliberately not `check_load_more_permissions`: that one is public by
					// design, because frontend load-more must work for logged-out visitors.
					// The preview only ever serves the builder, so it takes the builder's
					// own capability.
					'permission_callback' => array( $this, 'check_builder_permissions' ),
				),
			),
			'/module/post-carousel/preview'     => array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'render_post_carousel_preview' ),
					'permission_callback' => array( $this, 'check_builder_permissions' ),
				),
			),
		);

		/**
		 * Filter the Post Grid module REST API routes.
		 *
		 * Allows developers to modify the available routes for the Post Grid module API.
		 *
		 * @since 3.4.1
		 *
		 * @param array<string, array<int, array<string, list<$this|string>|string>>> $routes         Default routes configuration.
		 * @param self                                                                $route_instance The current Post Grid API instance.
		 */
		return apply_filters( 'divi_squad_rest_post_grid_module_rest_routes', $routes, $this );
	}

	/**
	 * Only users who can edit content may request a builder preview.
	 *
	 * Matches the capability the Visual Builder itself is gated on, and keeps the route
	 * from running queries for anonymous callers — unlike the load-more route beside it,
	 * which is public because frontend pagination has to work for visitors.
	 *
	 * @since 5.0.0
	 *
	 * @return bool
	 */
	public function check_builder_permissions(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * Builder preview for Post Grid — items wrapped in a bare `li`.
	 *
	 * @since 5.0.0
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function render_post_grid_preview( WP_REST_Request $request ) {
		return $this->render_builder_preview( $request, 'li', '' );
	}

	/**
	 * Builder preview for Post Carousel — items wrapped in `div.swiper-slide`.
	 *
	 * Same markers and same substitution as the grid; only the wrapper differs, matching
	 * what Post_Carousel::render_callback() emits.
	 *
	 * @since 5.0.0
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function render_post_carousel_preview( WP_REST_Request $request ) {
		return $this->render_builder_preview( $request, 'div', 'swiper-slide' );
	}

	/**
	 * Render real post items for a Visual Builder preview.
	 *
	 * The builder cannot build the marker template itself — those markers are emitted by
	 * the child modules' PHP, which never runs there. It sends the child element
	 * configurations instead and the server rebuilds the identical template, then hands it
	 * to the same render path the frontend uses.
	 *
	 * The item wrapper is a parameter of the route, not of the request: both modules render
	 * the same markers and differ only in how each item is wrapped, and that is a fact about
	 * the module rather than something a caller should be able to choose.
	 *
	 * @since 5.0.0
	 *
	 * @param WP_REST_Request $request    Full details about the request.
	 * @param string          $item_tag   Wrapper tag for each rendered item.
	 * @param string          $item_class Extra class applied to each item wrapper.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	protected function render_builder_preview( WP_REST_Request $request, string $item_tag, string $item_class ) {
		try {
			$module_class = '\DiviSquad\Builder\Version5\Modules\Dynamic_Content\Post_Grid';

			if ( ! class_exists( $module_class ) ) {
				return new WP_Error(
					'rest_module_unavailable',
					esc_html__( 'The Divi 5 Post Grid module is not available.', 'squad-modules-for-divi' ),
					array( 'status' => 501 )
				);
			}

			$params = (array) $request->get_json_params();

			// The module's raw `query.innerContent` values; mapping to WP_Query arguments
			// stays server-side in build_client_query_args() so there is one definition.
			$query_inner = array_map(
				array( Sanitization::class, 'sanitize_array' ),
				wp_unslash( (array) ( $params['queryInner'] ?? array() ) )
			);

			$elements = array_map(
				array( Sanitization::class, 'sanitize_array' ),
				wp_unslash( (array) ( $params['elements'] ?? array() ) )
			);

			/**
			 * Filter how many posts a builder preview renders.
			 *
			 * The preview exists to judge layout, not to mirror the configured count, so it
			 * is capped — an unbounded query would run on every attribute change.
			 *
			 * @since 5.0.0
			 *
			 * @param int  $count          Maximum posts rendered in a preview.
			 * @param self $route_instance The current Post Grid API instance.
			 */
			$preview_count = max( 1, (int) apply_filters( 'divi_squad_post_grid_preview_posts', 4, $this ) );

			// Cap before mapping: listPostCount is what build_client_query_args() turns into
			// posts_per_page, so bounding it here bounds the query the preview runs.
			$query_inner['listPostCount'] = min(
				absint( $query_inner['listPostCount'] ?? $preview_count ),
				$preview_count
			);

			$html = $module_class::render_preview( $query_inner, $elements, $item_tag, $item_class );

			return $this->success_response(
				array( 'html' => Str::remove_new_lines_and_tabs( $html ) )
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Post grid (Divi 5) builder preview error' );

			// Empty markup lets the builder fall back to its skeleton rather than
			// surfacing a REST failure over a preview.
			return $this->success_response( array( 'html' => '' ) );
		}
	}

	/**
	 * Check if the current request has permission to load more posts.
	 *
	 * @since 3.4.1
	 * @return bool|WP_Error True if the request has access, WP_Error object otherwise.
	 */
	public function check_load_more_permissions() {
		/**
		 * Filter whether to allow post loading for any user.
		 *
		 * @since 3.4.1
		 *
		 * @param bool $allow_any      Whether to allow unauthenticated users to load posts.
		 * @param self $route_instance The current Post Grid API instance.
		 */
		$allow_any = apply_filters( 'divi_squad_rest_post_grid_allow_any_user', true, $this );

		// By default, allow anyone to load more posts since this is public content.
		if ( $allow_any ) {
			/**
			 * Fires after a successful permission check for post grid loading.
			 *
			 * @since 3.4.1
			 *
			 * @param self $route_instance The current Post Grid API instance.
			 */
			do_action( 'divi_squad_rest_post_grid_permission_check_passed', $this );

			return true;
		}

		// If restricted to logged-in users, check user status.
		if ( ! is_user_logged_in() ) {
			/**
			 * Filters the error message when an unauthenticated user isn't allowed to load posts.
			 *
			 * @since 3.4.1
			 *
			 * @param string $error_message  The error message.
			 * @param self   $route_instance The current Post Grid API instance.
			 */
			$error_message = apply_filters(
				'divi_squad_rest_post_grid_permission_error_message',
				esc_html__( 'You must be logged in to load more posts.', 'squad-modules-for-divi' ),
				$this
			);

			return new WP_Error(
				'rest_forbidden',
				$error_message,
				array( 'status' => 403 )
			);
		}

		/**
		 * Fires after a successful permission check for post grid loading.
		 *
		 * @since 3.4.1
		 *
		 * @param self $route_instance The current Post Grid API instance.
		 */
		do_action( 'divi_squad_rest_post_grid_permission_check_passed', $this );

		return true;
	}

	/**
	 * Load more posts for the Post Grid module.
	 *
	 * Processes REST API requests to load additional posts with the given parameters.
	 *
	 * @since 3.0.0
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_REST_Response|WP_Error Response object on success, or WP_Error object on failure.
	 */
	public function load_more_posts( WP_REST_Request $request ) {
		try {
			$params = $request->get_json_params();

			/**
			 * Fires before validating post grid load more parameters.
			 *
			 * @since 3.4.1
			 *
			 * @param array           $params         The request parameters.
			 * @param WP_REST_Request $request        The REST request object.
			 * @param self            $route_instance The current Post Grid API instance.
			 */
			do_action( 'divi_squad_rest_post_grid_before_validate_params', $params, $request, $this );

			if ( ! isset( $params['query_args'], $params['content'] ) ) {
				/**
				 * Filters the error message when invalid parameters are provided.
				 *
				 * @since 3.4.1
				 *
				 * @param string          $error_message  The error message.
				 * @param array           $params         The request parameters.
				 * @param WP_REST_Request $request        The REST request object.
				 * @param self            $route_instance The current Post Grid API instance.
				 */
				$error_message = apply_filters(
					'divi_squad_rest_post_grid_invalid_params_error_message',
					esc_html__( 'Invalid or missing parameters.', 'squad-modules-for-divi' ),
					$params,
					$request,
					$this
				);

				return new WP_Error(
					'rest_invalid_params',
					$error_message,
					array( 'status' => 400 )
				);
			}

			$query_params = $this->sanitize_and_prepare_query_params( $params['query_args'] );
			$content      = wp_kses_post( $params['content'] );

			/**
			 * Filters the query parameters before fetching posts.
			 *
			 * @since 3.4.1
			 *
			 * @param array           $query_params   The sanitized query parameters.
			 * @param array           $params         The original request parameters.
			 * @param WP_REST_Request $request        The REST request object.
			 * @param self            $route_instance The current Post Grid API instance.
			 */
			$query_params = apply_filters( 'divi_squad_rest_post_grid_query_params', $query_params, $params, $request, $this );

			/**
			 * Filters the content template before fetching posts.
			 *
			 * @since 3.4.1
			 *
			 * @param string          $content        The sanitized content template.
			 * @param array           $params         The original request parameters.
			 * @param WP_REST_Request $request        The REST request object.
			 * @param self            $route_instance The current Post Grid API instance.
			 */
			$content = apply_filters( 'divi_squad_rest_post_grid_content_template', $content, $params, $request, $this );

			/**
			 * Fires before loading more posts.
			 *
			 * @since 3.4.1
			 *
			 * @param array           $query_params   The query parameters.
			 * @param string          $content        The content template.
			 * @param WP_REST_Request $request        The REST request object.
			 * @param self            $route_instance The current Post Grid API instance.
			 */
			do_action( 'divi_squad_rest_post_grid_before_load_more', $query_params, $content, $request, $this );

			// Initialize the module.
			$post_grid_module = new Post_Grid_Module();
			$post_grid_module->squad_init_custom_hooks();

			// Get the posts HTML.
			$posts = Post_Grid_Module::squad_get_posts_html( $query_params, $content );

			/**
			 * Fires after loading more posts.
			 *
			 * @since 3.4.1
			 *
			 * @param string          $posts          The HTML for the loaded posts.
			 * @param array           $query_params   The query parameters.
			 * @param string          $content        The content template.
			 * @param WP_REST_Request $request        The REST request object.
			 * @param self            $route_instance The current Post Grid API instance.
			 */
			do_action( 'divi_squad_rest_post_grid_after_load_more', $posts, $query_params, $content, $request, $this );

			if ( '' === $posts ) {
				/**
				 * Filters the error message when no posts are found.
				 *
				 * @since 3.4.1
				 *
				 * @param string          $error_message  The error message.
				 * @param array           $query_params   The query parameters.
				 * @param WP_REST_Request $request        The REST request object.
				 * @param self            $route_instance The current Post Grid API instance.
				 */
				$error_message = apply_filters(
					'divi_squad_rest_post_grid_no_posts_error_message',
					esc_html__( 'No posts found.', 'squad-modules-for-divi' ),
					$query_params,
					$request,
					$this
				);

				return new WP_Error(
					'rest_no_data',
					$error_message,
					array( 'status' => 404 )
				);
			}

			// Process content for response.
			$html_content = Str::remove_new_lines_and_tabs( $posts );

			/**
			 * Filters the REST response data after successfully loading posts.
			 *
			 * @since 3.4.1
			 *
			 * @param array           $response_data  The response data.
			 * @param string          $posts          The HTML for the loaded posts.
			 * @param array           $query_params   The query parameters.
			 * @param WP_REST_Request $request        The REST request object.
			 * @param self            $route_instance The current Post Grid API instance.
			 */
			$response_data = apply_filters(
				'divi_squad_rest_post_grid_success_response',
				array(
					'type'   => 'success',
					'offset' => $query_params['list_post_offset'],
					'html'   => $html_content,
				),
				$posts,
				$query_params,
				$request,
				$this
			);

			return rest_ensure_response( $response_data );
		} catch ( Throwable $e ) {
			// Log error.
			divi_squad()->log_error( $e, sprintf( 'Post grid load more error: %s', $e->getMessage() ) );

			/**
			 * Fires when an error occurs during post loading.
			 *
			 * @since 3.4.1
			 *
			 * @param Throwable       $e              The exception that was thrown.
			 * @param array           $params         The request parameters.
			 * @param WP_REST_Request $request        The REST request object.
			 * @param self            $route_instance The current Post Grid API instance.
			 */
			do_action( 'divi_squad_rest_post_grid_load_error', $e, $request->get_json_params(), $request, $this );

			/**
			 * Filters the error response when post loading fails.
			 *
			 * @since 3.4.1
			 *
			 * @param WP_Error        $error          The error object.
			 * @param Throwable       $e              The exception that was thrown.
			 * @param WP_REST_Request $request        The REST request object.
			 * @param self            $route_instance The current Post Grid API instance.
			 */
			return apply_filters(
				'divi_squad_rest_post_grid_error_response',
				new WP_Error(
					'rest_error',
					esc_html__( 'Unable to load more posts. Please try again later.', 'squad-modules-for-divi' ),
					array( 'status' => 500 )
				),
				$e,
				$request,
				$this
			);
		}
	}

	/**
	 * Load more posts for the native Divi 5 Post Grid module.
	 *
	 * The Divi 5 module emits base64-encoded element markers; this re-renders the next
	 * page of grid items from the decoded marker template and the client query args.
	 *
	 * @since 3.4.0
	 *
	 * @param WP_REST_Request $request Full details about the request.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function load_more_posts_divi5( WP_REST_Request $request ) {
		try {
			$module_class = '\DiviSquad\Builder\Version5\Modules\Dynamic_Content\Post_Grid';
			if ( ! class_exists( $module_class ) ) {
				return new WP_Error(
					'rest_unavailable',
					esc_html__( 'The Divi 5 Post Grid module is not available.', 'squad-modules-for-divi' ),
					array( 'status' => 501 )
				);
			}

			$params = $request->get_json_params();

			if ( ! isset( $params['query_args'], $params['content'] ) ) {
				return new WP_Error(
					'rest_invalid_params',
					esc_html__( 'Invalid or missing parameters.', 'squad-modules-for-divi' ),
					array( 'status' => 400 )
				);
			}

			$client_args = array_map( array( Sanitization::class, 'sanitize_array' ), wp_unslash( (array) $params['query_args'] ) );
			$offset      = isset( $client_args['offset'] ) ? absint( $client_args['offset'] ) : 0;

			// The frontend sends the marker template base64-encoded so its HTML comments survive transport.
			$template = (string) base64_decode( (string) $params['content'], true );
			if ( '' === trim( $template ) ) {
				return new WP_Error(
					'rest_invalid_params',
					esc_html__( 'Invalid template.', 'squad-modules-for-divi' ),
					array( 'status' => 400 )
				);
			}

			$html = $module_class::render_more_posts( $client_args, $template );

			if ( '' === $html ) {
				return new WP_Error(
					'rest_no_data',
					esc_html__( 'No posts found.', 'squad-modules-for-divi' ),
					array( 'status' => 404 )
				);
			}

			return rest_ensure_response(
				array(
					'type'   => 'success',
					'offset' => $offset,
					'html'   => Str::remove_new_lines_and_tabs( $html ),
				)
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, sprintf( 'Post grid (Divi 5) load more error: %s', $e->getMessage() ) );

			return new WP_Error(
				'rest_error',
				esc_html__( 'Unable to load more posts. Please try again later.', 'squad-modules-for-divi' ),
				array( 'status' => 500 )
			);
		}
	}

	/**
	 * Sanitize and prepare query parameters.
	 *
	 * @since 3.0.0
	 *
	 * @param array<string, string> $query_args Query arguments.
	 *
	 * @return array<string, array<array<int|string>|string>|int|string> Sanitized query arguments.
	 */
	private function sanitize_and_prepare_query_params( array $query_args ): array {
		$query_params = array_map( array( Sanitization::class, 'sanitize_array' ), wp_unslash( $query_args ) );

		$posts_per_page    = isset( $query_params['posts_per_page'] ) ? absint( $query_params['posts_per_page'] ) : 10;
		$post_query_offset = isset( $query_params['offset'] ) ? absint( $query_params['offset'] ) : $posts_per_page;

		$query_params['list_post_offset'] = $post_query_offset;
		$query_params['is_rest_query']    = 'on';

		/**
		 * Filters the prepared query parameters.
		 *
		 * @since 3.4.1
		 *
		 * @param array<string, mixed>  $query_params   The prepared query parameters.
		 * @param array<string, string> $query_args     The original query arguments.
		 * @param self                  $route_instance The current Post Grid API instance.
		 */
		return apply_filters( 'divi_squad_rest_post_grid_prepared_query_params', $query_params, $query_args, $this );
	}
}
