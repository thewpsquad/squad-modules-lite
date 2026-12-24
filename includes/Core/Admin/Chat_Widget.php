<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * The support chat widget, on this plugin's own admin screens.
 *
 * @since   5.2.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Core\Admin;

use DiviSquad\Core\Supports\Links;
use DiviSquad\Utils\Helper as HelperUtil;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

/**
 * Loads the support portal's chat widget where a Squad screen is open.
 *
 * Three limits, and each one is the answer to a way this could be a nuisance.
 *
 * **Only on this plugin's own screens.** `is_squad_page()` is the same gate the
 * admin app uses. A support widget riding along on Posts, on WooCommerce orders
 * or on somebody else's settings page is an intrusion into a site we are guests
 * on, and it would put a third-party script on screens that never asked for one.
 *
 * **Never on the front end.** Nothing here hooks a public action. A visitor to a
 * customer's site has no business being offered our support desk, and the script
 * would be a third-party request on a page we do not own.
 *
 * **Switchable off, in one filter.** An agency handing a site to a client will
 * not want our chat in their admin, and they should not have to edit anything to
 * be rid of it.
 *
 * @since   5.2.0
 * @package DiviSquad
 */
class Chat_Widget {

	/**
	 * The handle the script is registered under.
	 *
	 * @since 5.2.0
	 *
	 * @var string
	 */
	public const HANDLE = 'divi-squad-chat-widget';

	/**
	 * Hook in.
	 *
	 * @since 5.2.0
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_filter( 'script_loader_tag', array( $this, 'add_widget_attributes' ), 10, 2 );
	}

	/**
	 * Whether the widget should load on the screen being rendered.
	 *
	 * @since 5.2.0
	 *
	 * @return bool
	 */
	public function is_enabled(): bool {
		if ( ! is_admin() || ! HelperUtil::is_squad_page() ) {
			return false;
		}

		/**
		 * Filters whether the support chat widget loads.
		 *
		 * @since 5.2.0
		 *
		 * @param bool $enabled Whether to load the widget.
		 */
		return (bool) apply_filters( 'divi_squad_chat_widget_enabled', true );
	}

	/**
	 * Enqueue the widget.
	 *
	 * @since 5.2.0
	 *
	 * @return void
	 */
	public function enqueue(): void {
		try {
			if ( ! $this->is_enabled() ) {
				return;
			}

			wp_enqueue_script(
				self::HANDLE,
				Links::PORTAL_URL . 'chat-widget.js',
				array(),
				divi_squad()->get_version(),
				true
			);
		} catch ( Throwable $e ) {
			divi_squad()->log_error( $e, 'Failed to enqueue the support chat widget' );
		}
	}

	/**
	 * Tell the widget which product the person asking is using.
	 *
	 * `wp_enqueue_script()` has no argument for arbitrary attributes, so the tag is
	 * rewritten as it is printed. The product and version travel with the request
	 * because the first thing anyone is asked in support is which plugin and which
	 * version, and the answer is already known here. The dotted version, not
	 * `get_version()`, which answers a timestamp on a development install and would
	 * report a nonsense version to the desk.
	 *
	 * @since 5.2.0
	 *
	 * @param string $tag    The script tag.
	 * @param string $handle The handle being printed.
	 * @return string
	 */
	public function add_widget_attributes( string $tag, string $handle ): string {
		if ( self::HANDLE !== $handle ) {
			return $tag;
		}

		$attributes = sprintf(
			' data-product="%1$s" data-product-version="%2$s"',
			esc_attr( 'squad-modules-for-divi' ),
			esc_attr( divi_squad()->get_version_dot() )
		);

		return str_replace( ' src=', $attributes . ' src=', $tag );
	}
}
