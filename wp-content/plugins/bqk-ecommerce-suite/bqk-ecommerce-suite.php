<?php
/**
 * Plugin Name: BQK E-Commerce Suite
 * Description: Tách biệt và nâng cấp các nghiệp vụ TMĐT cho WooCommerce: VietQR động, REST API tra cứu QR, giới hạn COD và tối ưu phương thức vận chuyển.
 * Version: 1.0.0
 * Author: Bùi Quang Khải
 * Text Domain: bqk-ecommerce-suite
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) {
	exit;
}

define('BQK_ECOMMERCE_VERSION', '1.0.0');
define('BQK_ECOMMERCE_PATH', plugin_dir_path(__FILE__));
define('BQK_ECOMMERCE_URL', plugin_dir_url(__FILE__));

require_once BQK_ECOMMERCE_PATH . 'includes/class-settings.php';
require_once BQK_ECOMMERCE_PATH . 'includes/class-checkout-rules.php';
require_once BQK_ECOMMERCE_PATH . 'includes/class-vietqr.php';

/**
 * Main plugin bootstrap.
 */
final class BQK_Ecommerce_Suite
{
	/**
	 * @var BQK_Ecommerce_Suite|null
	 */
	private static $instance = null;

	/**
	 * @return BQK_Ecommerce_Suite
	 */
	public static function instance()
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct()
	{
		add_action('plugins_loaded', array($this, 'init'));
	}

	/**
	 * Initialize plugin components once WooCommerce is loaded.
	 */
	public function init()
	{
		if (!class_exists('WooCommerce')) {
			add_action('admin_notices', array($this, 'render_missing_wc_notice'));
			return;
		}

		$settings = new BQK_Settings();
		$settings->register();

		$rules = new BQK_Checkout_Rules($settings);
		$rules->register();

		$vietqr = new BQK_VietQR($settings);
		$vietqr->register();
	}

	/**
	 * Render admin notice when WooCommerce is inactive.
	 */
	public function render_missing_wc_notice()
	{
		if (!current_user_can('activate_plugins')) {
			return;
		}
		echo '<div class="notice notice-warning"><p>';
		echo esc_html__('BQK E-Commerce Suite yêu cầu plugin WooCommerce được kích hoạt để hoạt động.', 'bqk-ecommerce-suite');
		echo '</p></div>';
	}

	/**
	 * Seed default plugin settings on activation.
	 */
	public static function activate()
	{
		if (false === get_option(BQK_Settings::OPTION_KEY)) {
			add_option(BQK_Settings::OPTION_KEY, BQK_Settings::defaults());
		}
	}
}

register_activation_hook(__FILE__, array('BQK_Ecommerce_Suite', 'activate'));
BQK_Ecommerce_Suite::instance();
