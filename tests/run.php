<?php
/**
 * Unit test suite for BQK E-Commerce Suite (zero external dependencies).
 * Run: php tests/run.php
 */

define('ABSPATH', __DIR__ . '/../');

if (!function_exists('sanitize_key')) {
	function sanitize_key($key)
	{
		$key = strtolower((string) $key);
		return preg_replace('/[^a-z0-9_\-]/', '', $key);
	}
}
if (!function_exists('sanitize_text_field')) {
	function sanitize_text_field($str)
	{
		return trim(strip_tags((string) $str));
	}
}
if (!function_exists('absint')) {
	function absint($maybeint)
	{
		return abs((int) $maybeint);
	}
}

require_once __DIR__ . '/../wp-content/plugins/bqk-ecommerce-suite/includes/class-settings.php';
require_once __DIR__ . '/../wp-content/plugins/bqk-ecommerce-suite/includes/class-checkout-rules.php';
require_once __DIR__ . '/../wp-content/plugins/bqk-ecommerce-suite/includes/class-vietqr.php';

$passed = 0;
$failed = 0;

function bqk_assert_same($expected, $actual, $label)
{
	global $passed, $failed;
	if ($expected === $actual) {
		$passed++;
		echo "[PASS] $label\n";
	} else {
		$failed++;
		echo "[FAIL] $label\n  Expected: " . var_export($expected, true) . "\n  Actual:   " . var_export($actual, true) . "\n";
	}
}

// 1. Settings sanitization tests
$settings  = new BQK_Settings();
$sanitized = $settings->sanitize_settings(array(
	'bank_id'                => 'MBBank!@#',
	'account_no'             => '1023-456-789',
	'account_name'           => '<b>DEMO USER</b>',
	'qr_template'            => 'invalid_tpl',
	'cod_limit_enabled'      => '1',
	'cod_max_amount'         => '2500000',
	'hide_flat_rate_on_free' => '',
));

bqk_assert_same('mbbank', $sanitized['bank_id'], 'Sanitize bank_id strips invalid chars and lowercases');
bqk_assert_same('1023456789', $sanitized['account_no'], 'Sanitize account_no strips dashes/spaces');
bqk_assert_same('DEMO USER', $sanitized['account_name'], 'Sanitize account_name strips HTML tags');
bqk_assert_same('compact2', $sanitized['qr_template'], 'Invalid qr_template falls back to compact2');
bqk_assert_same(1, $sanitized['cod_limit_enabled'], 'Enabled checkbox normalizes to 1');
bqk_assert_same(2500000, $sanitized['cod_max_amount'], 'cod_max_amount parses positive integer');
bqk_assert_same(0, $sanitized['hide_flat_rate_on_free'], 'Empty checkbox normalizes to 0');

// 2. COD limit rule tests
bqk_assert_same(true, BQK_Checkout_Rules::is_cod_allowed(1500000, 2000000, true), 'COD allowed below max amount');
bqk_assert_same(true, BQK_Checkout_Rules::is_cod_allowed(2000000, 2000000, true), 'COD allowed at exact max amount boundary');
bqk_assert_same(false, BQK_Checkout_Rules::is_cod_allowed(2000001, 2000000, true), 'COD blocked above max amount');
bqk_assert_same(true, BQK_Checkout_Rules::is_cod_allowed(5000000, 2000000, false), 'COD allowed when limit rule is disabled');

// 3. Shipping filter tests
$rates = array(
	'flat_rate:1'     => (object) array('method_id' => 'flat_rate'),
	'free_shipping:3' => (object) array('method_id' => 'free_shipping'),
	'local_pickup:4'  => (object) array('method_id' => 'local_pickup'),
);
$filtered = BQK_Checkout_Rules::apply_shipping_rules($rates, true);
bqk_assert_same(false, isset($filtered['flat_rate:1']), 'flat_rate hidden when free_shipping is available');
bqk_assert_same(true, isset($filtered['free_shipping:3']), 'free_shipping kept');
bqk_assert_same(true, isset($filtered['local_pickup:4']), 'local_pickup kept alongside free_shipping');

$no_free_rates = array(
	'flat_rate:1'    => (object) array('method_id' => 'flat_rate'),
	'local_pickup:4' => (object) array('method_id' => 'local_pickup'),
);
$kept = BQK_Checkout_Rules::apply_shipping_rules($no_free_rates, true);
bqk_assert_same(true, isset($kept['flat_rate:1']), 'flat_rate kept when free_shipping is absent');

$disabled_filtered = BQK_Checkout_Rules::apply_shipping_rules($rates, false);
bqk_assert_same(true, isset($disabled_filtered['flat_rate:1']), 'flat_rate kept when rule is disabled');

// 4. VietQR URL builder tests
$qr_url = BQK_VietQR::build_qr_url('Vietcombank', '1023456789', 'BUI QUANG KHAI', 1590000, 'DH352', 'compact2');
bqk_assert_same(
	'https://img.vietqr.io/image/vietcombank-1023456789-compact2.png?amount=1590000&addInfo=DH352&accountName=BUI%20QUANG%20KHAI',
	$qr_url,
	'VietQR URL builds and encodes query parameters properly'
);

$clamped_qr = BQK_VietQR::build_qr_url('acb', '999', 'DEMO', -500, 'DH1', 'unknown');
bqk_assert_same(
	'https://img.vietqr.io/image/acb-999-compact2.png?amount=0&addInfo=DH1&accountName=DEMO',
	$clamped_qr,
	'Negative amount clamps to 0 and unknown template falls back to compact2'
);

echo "\nTotal: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
