<?php
/**
 * YooAnalytics promotional banner for wp-admin.
 *
 * @package NowPayments_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Promotes YooAnalytics on the NOWPayments settings, product and order screens.
 *
 * Hidden once YooAnalytics is active, or for good once the user dismisses it on any screen.
 */
class NPWC_YooAnalytics_Banner {

	/**
	 * YooAnalytics main plugin file, relative to the plugins directory.
	 */
	const PLUGIN_FILE = 'yooanalytics/yooanalytics.php';

	/**
	 * User meta key set when the banner is dismissed.
	 */
	const DISMISSED_META = 'npwc_yooanalytics_banner_dismissed';

	/**
	 * AJAX action, also used as the nonce action.
	 */
	const DISMISS_ACTION = 'npwc_dismiss_yooanalytics_banner';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'admin_notices', array( $this, 'render' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_' . self::DISMISS_ACTION, array( $this, 'dismiss' ) );
	}

	/**
	 * Enqueue banner assets, only where the banner is shown.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_show() ) {
			return;
		}

		wp_enqueue_style(
			'npwc-yooanalytics-banner',
			NPWC_PLUGIN_URL . 'assets/css/npwc-yooanalytics-banner.css',
			array( 'npwc-admin' ),
			NPWC_VERSION
		);

		wp_enqueue_script(
			'npwc-yooanalytics-banner',
			NPWC_PLUGIN_URL . 'assets/js/npwc-yooanalytics-banner.js',
			array( 'jquery' ),
			NPWC_VERSION,
			true
		);

		wp_localize_script(
			'npwc-yooanalytics-banner',
			'npwcYooAnalyticsBanner',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'action'  => self::DISMISS_ACTION,
				'nonce'   => wp_create_nonce( self::DISMISS_ACTION ),
			)
		);
	}

	/**
	 * Print the banner.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! $this->should_show() ) {
			return;
		}

		$cta = $this->get_cta();
		?>
		<div class="notice is-dismissible npwc-yoo-notice">
			<div class="npwc-yoo-banner">
				<img class="npwc-yoo-banner__icon" src="<?php echo esc_url( NPWC_PLUGIN_URL . 'assets/images/yooanalytics-icon.svg' ); ?>" width="52" height="52" alt="" />
				<div class="npwc-yoo-banner__body">
					<p class="npwc-yoo-banner__brand">
						YooAnalytics
						<span class="npwc-yoo-banner__pill"><?php esc_html_e( '30-day free trial', 'nowpayments-for-woocommerce' ); ?></span>
					</p>
					<p class="npwc-yoo-banner__title"><?php esc_html_e( 'You know your sales. Do you know what each order actually earns you?', 'nowpayments-for-woocommerce' ); ?></p>
					<p class="npwc-yoo-banner__text"><?php esc_html_e( 'Fees, shipping, and product costs quietly eat your margins. Activate YooAnalytics free for 30 days and see your real WooCommerce profit, customer LTV, and best channels in 2 minutes. No credit card required.', 'nowpayments-for-woocommerce' ); ?></p>
				</div>
				<div class="npwc-yoo-banner__actions">
					<a class="npwc-yoo-banner__cta" href="<?php echo esc_url( $cta['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $cta['label'] ); ?></a>
					<span class="npwc-yoo-banner__note"><?php esc_html_e( 'No credit card · Cancel anytime', 'nowpayments-for-woocommerce' ); ?></span>
					<button type="button" class="npwc-yoo-banner__dismiss"><?php esc_html_e( 'No thanks, I\'ll keep guessing', 'nowpayments-for-woocommerce' ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Remember that the current user dismissed the banner.
	 *
	 * @return void
	 */
	public function dismiss() {
		check_ajax_referer( self::DISMISS_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( null, 403 );
		}

		update_user_meta( get_current_user_id(), self::DISMISSED_META, 1 );
		wp_send_json_success();
	}

	/**
	 * Whether the banner should be shown to the current user on the current screen.
	 *
	 * @return bool
	 */
	private function should_show() {
		return $this->is_supported_screen()
			&& current_user_can( 'manage_woocommerce' )
			&& ! class_exists( 'YooAnalytics' )
			&& ! get_user_meta( get_current_user_id(), self::DISMISSED_META, true );
	}

	/**
	 * Whether a NOWPayments settings, product or order screen is being viewed.
	 *
	 * @return bool
	 */
	private function is_supported_screen() {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return false;
		}

		// Add/edit product, and the products list.
		if ( in_array( $screen->id, array( 'product', 'edit-product' ), true ) ) {
			return true;
		}

		// Order list and edit screens. With HPOS both share the ID returned by WooCommerce (function missing in older versions).
		$order_screens = array( 'shop_order', 'edit-shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$order_screens[] = wc_get_page_screen_id( 'shop-order' );
		}

		if ( in_array( $screen->id, $order_screens, true ) ) {
			return true;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen check.
		$page    = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		$tab     = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';
		$section = isset( $_GET['section'] ) ? sanitize_text_field( wp_unslash( $_GET['section'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return 'wc-settings' === $page && 'checkout' === $tab && 'nowpayments' === $section;
	}

	/**
	 * Main button: activate, install, or view on WordPress.org, depending on what the user can do.
	 *
	 * @return array{url:string,label:string}
	 */
	private function get_cta() {
		if ( file_exists( WP_PLUGIN_DIR . '/' . self::PLUGIN_FILE ) ) {
			if ( current_user_can( 'activate_plugin', self::PLUGIN_FILE ) ) {
				return array(
					'url'   => wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( self::PLUGIN_FILE ) ), 'activate-plugin_' . self::PLUGIN_FILE ),
					'label' => __( 'Activate My Free 30-Day Trial', 'nowpayments-for-woocommerce' ),
				);
			}
		} elseif ( current_user_can( 'install_plugins' ) ) {
			return array(
				'url'   => wp_nonce_url( self_admin_url( 'update.php?action=install-plugin&plugin=yooanalytics' ), 'install-plugin_yooanalytics' ),
				'label' => __( 'Install & Activate Free Trial', 'nowpayments-for-woocommerce' ),
			);
		}

		return array(
			'url'   => 'https://wordpress.org/plugins/yooanalytics/',
			'label' => __( 'View YooAnalytics', 'nowpayments-for-woocommerce' ),
		);
	}
}
