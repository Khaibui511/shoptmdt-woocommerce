<?php
/**
 * Checkout & Shipping business rules for WooCommerce.
 */

if (!defined('ABSPATH')) {
	exit;
}

class BQK_Checkout_Rules
{
	/**
	 * @var BQK_Settings
	 */
	private $settings;

	public function __construct(BQK_Settings $settings)
	{
		$this->settings = $settings;
	}

	/**
	 * Register WooCommerce hooks.
	 */
	public function register()
	{
		add_filter('woocommerce_package_rates', array($this, 'filter_shipping_rates'), 100, 2);
		add_filter('woocommerce_available_payment_gateways', array($this, 'filter_payment_gateways'));
	}

	/**
	 * Pure helper: determine whether flat_rate shipping should be hidden.
	 *
	 * @param array<string, object> $rates
	 * @param bool                  $enabled
	 * @return array<string, object>
	 */
	public static function apply_shipping_rules($rates, $enabled = true)
	{
		if (!$enabled || !is_array($rates)) {
			return $rates;
		}

		$has_free = false;
		foreach ($rates as $rate) {
			if (isset($rate->method_id) && 'free_shipping' === $rate->method_id) {
				$has_free = true;
				break;
			}
		}

		if (!$has_free) {
			return $rates;
		}

		foreach ($rates as $rate_id => $rate) {
			// Hide flat_rate when free shipping applies, while keeping local_pickup.
			if (isset($rate->method_id) && 'flat_rate' === $rate->method_id) {
				unset($rates[$rate_id]);
			}
		}

		return $rates;
	}

	/**
	 * Pure helper: determine whether COD gateway should remain available.
	 *
	 * @param float $cart_total
	 * @param float $max_amount
	 * @param bool  $enabled
	 * @return bool
	 */
	public static function is_cod_allowed($cart_total, $max_amount, $enabled = true)
	{
		if (!$enabled || $max_amount <= 0) {
			return true;
		}
		return (float) $cart_total <= (float) $max_amount;
	}

	/**
	 * Filter shipping rates on WooCommerce checkout/cart.
	 *
	 * @param array $rates
	 * @param array $package
	 * @return array
	 */
	public function filter_shipping_rates($rates, $package)
	{
		$enabled = !empty($this->settings->get('hide_flat_rate_on_free'));
		return self::apply_shipping_rules($rates, $enabled);
	}

	/**
	 * Filter payment gateways (supports Classic Checkout & WooCommerce Blocks Store API).
	 *
	 * @param array $gateways
	 * @return array
	 */
	public function filter_payment_gateways($gateways)
	{
		if (is_admin() && !wp_doing_ajax()) {
			return $gateways;
		}

		if (!function_exists('WC') || null === WC()->cart || WC()->cart->is_empty()) {
			return $gateways;
		}

		$enabled    = !empty($this->settings->get('cod_limit_enabled'));
		$max_amount = (float) $this->settings->get('cod_max_amount');
		$cart_total = (float) WC()->cart->get_total('edit');

		if (!self::is_cod_allowed($cart_total, $max_amount, $enabled)) {
			unset($gateways['cod']);
		}

		return $gateways;
	}
}
