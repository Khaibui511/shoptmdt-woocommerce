<?php
/**
 * Admin Settings management for BQK E-Commerce Suite.
 */

if (!defined('ABSPATH')) {
	exit;
}

class BQK_Settings
{
	const OPTION_KEY = 'bqk_ecommerce_settings';
	const PAGE_SLUG  = 'bqk-ecommerce-settings';

	/**
	 * Default configuration values.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults()
	{
		return array(
			'bank_id'                => 'vietcombank',
			'account_no'             => '0000000000',
			'account_name'           => 'CHU TAI KHOAN DEMO',
			'qr_template'            => 'compact2',
			'cod_limit_enabled'      => 1,
			'cod_max_amount'         => 2000000,
			'hide_flat_rate_on_free' => 1,
		);
	}

	/**
	 * Register WordPress admin hooks.
	 */
	public function register()
	{
		add_action('admin_menu', array($this, 'add_submenu'));
		add_action('admin_init', array($this, 'register_settings'));
	}

	/**
	 * Return merged plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_all()
	{
		$saved = function_exists('get_option') ? get_option(self::OPTION_KEY, array()) : array();
		if (!is_array($saved)) {
			$saved = array();
		}
		return array_merge(self::defaults(), $saved);
	}

	/**
	 * Get a single setting key with default fallback.
	 *
	 * @param string $key
	 * @return mixed
	 */
	public function get($key)
	{
		$all      = $this->get_all();
		$defaults = self::defaults();
		return isset($all[$key]) ? $all[$key] : (isset($defaults[$key]) ? $defaults[$key] : null);
	}

	/**
	 * Add submenu page under WooCommerce.
	 */
	public function add_submenu()
	{
		add_submenu_page(
			'woocommerce',
			__('BQK TMĐT Settings', 'bqk-ecommerce-suite'),
			__('BQK TMĐT', 'bqk-ecommerce-suite'),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array($this, 'render_page')
		);
	}

	/**
	 * Register option group, sections, and fields.
	 */
	public function register_settings()
	{
		register_setting(
			self::PAGE_SLUG,
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array($this, 'sanitize_settings'),
				'default'           => self::defaults(),
			)
		);

		add_settings_section(
			'bqk_vietqr_section',
			__('Cấu hình VietQR động', 'bqk-ecommerce-suite'),
			'__return_false',
			self::PAGE_SLUG
		);

		add_settings_field('bank_id', __('Ngân hàng (VietQR ID)', 'bqk-ecommerce-suite'), array($this, 'render_text_field'), self::PAGE_SLUG, 'bqk_vietqr_section', array('key' => 'bank_id', 'hint' => 'Ví dụ: vietcombank, mbbank, techcombank, acb'));
		add_settings_field('account_no', __('Số tài khoản', 'bqk-ecommerce-suite'), array($this, 'render_text_field'), self::PAGE_SLUG, 'bqk_vietqr_section', array('key' => 'account_no'));
		add_settings_field('account_name', __('Tên chủ tài khoản', 'bqk-ecommerce-suite'), array($this, 'render_text_field'), self::PAGE_SLUG, 'bqk_vietqr_section', array('key' => 'account_name', 'hint' => 'Viết hoa không dấu'));
		add_settings_field('qr_template', __('Mẫu ảnh VietQR', 'bqk-ecommerce-suite'), array($this, 'render_select_field'), self::PAGE_SLUG, 'bqk_vietqr_section', array(
			'key'     => 'qr_template',
			'options' => array(
				'compact2' => 'compact2 (QR + Thông tin + Logo)',
				'compact'  => 'compact (QR + Logo)',
				'qr_only'  => 'qr_only (Chỉ mã QR)',
			),
		));

		add_settings_section(
			'bqk_checkout_rules_section',
			__('Quy tắc Thanh toán & Vận chuyển', 'bqk-ecommerce-suite'),
			'__return_false',
			self::PAGE_SLUG
		);

		add_settings_field('cod_limit_enabled', __('Giới hạn COD theo giá trị đơn', 'bqk-ecommerce-suite'), array($this, 'render_checkbox_field'), self::PAGE_SLUG, 'bqk_checkout_rules_section', array('key' => 'cod_limit_enabled', 'label' => __('Ẩn COD khi giá trị giỏ hàng vượt ngưỡng', 'bqk-ecommerce-suite')));
		add_settings_field('cod_max_amount', __('Ngưỡng tối đa COD (VNĐ)', 'bqk-ecommerce-suite'), array($this, 'render_number_field'), self::PAGE_SLUG, 'bqk_checkout_rules_section', array('key' => 'cod_max_amount'));
		add_settings_field('hide_flat_rate_on_free', __('Tối ưu hiển thị vận chuyển', 'bqk-ecommerce-suite'), array($this, 'render_checkbox_field'), self::PAGE_SLUG, 'bqk_checkout_rules_section', array('key' => 'hide_flat_rate_on_free', 'label' => __('Ẩn Đồng giá khi đủ điều kiện Miễn phí vận chuyển (vẫn giữ Nhận tại cửa hàng)', 'bqk-ecommerce-suite')));
	}

	/**
	 * Sanitize settings array before saving to database.
	 *
	 * @param mixed $input
	 * @return array<string, mixed>
	 */
	public function sanitize_settings($input)
	{
		$defaults = self::defaults();
		if (!is_array($input)) {
			return $defaults;
		}

		$allowed_templates = array('compact2', 'compact', 'qr_only');
		$template          = isset($input['qr_template']) ? sanitize_key($input['qr_template']) : $defaults['qr_template'];
		if (!in_array($template, $allowed_templates, true)) {
			$template = $defaults['qr_template'];
		}

		$bank_id = isset($input['bank_id']) ? strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $input['bank_id'])) : $defaults['bank_id'];
		$acc_no  = isset($input['account_no']) ? preg_replace('/[^a-zA-Z0-9]/', '', $input['account_no']) : $defaults['account_no'];

		return array(
			'bank_id'                => '' !== $bank_id ? $bank_id : $defaults['bank_id'],
			'account_no'             => '' !== $acc_no ? $acc_no : $defaults['account_no'],
			'account_name'           => isset($input['account_name']) ? sanitize_text_field($input['account_name']) : $defaults['account_name'],
			'qr_template'            => $template,
			'cod_limit_enabled'      => !empty($input['cod_limit_enabled']) ? 1 : 0,
			'cod_max_amount'         => isset($input['cod_max_amount']) ? max(0, absint($input['cod_max_amount'])) : $defaults['cod_max_amount'],
			'hide_flat_rate_on_free' => !empty($input['hide_flat_rate_on_free']) ? 1 : 0,
		);
	}

	public function render_text_field($args)
	{
		$key   = $args['key'];
		$value = (string) $this->get($key);
		printf(
			'<input type="text" class="regular-text" name="%1$s[%2$s]" value="%3$s" />',
			esc_attr(self::OPTION_KEY),
			esc_attr($key),
			esc_attr($value)
		);
		if (!empty($args['hint'])) {
			printf('<p class="description">%s</p>', esc_html($args['hint']));
		}
	}

	public function render_number_field($args)
	{
		$key   = $args['key'];
		$value = absint($this->get($key));
		printf(
			'<input type="number" min="0" step="10000" class="regular-text" name="%1$s[%2$s]" value="%3$d" />',
			esc_attr(self::OPTION_KEY),
			esc_attr($key),
			$value
		);
	}

	public function render_checkbox_field($args)
	{
		$key     = $args['key'];
		$checked = !empty($this->get($key));
		printf(
			'<label><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s /> %4$s</label>',
			esc_attr(self::OPTION_KEY),
			esc_attr($key),
			checked($checked, true, false),
			esc_html($args['label'])
		);
	}

	public function render_select_field($args)
	{
		$key     = $args['key'];
		$current = (string) $this->get($key);
		printf('<select name="%1$s[%2$s]">', esc_attr(self::OPTION_KEY), esc_attr($key));
		foreach ($args['options'] as $val => $label) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr($val),
				selected($current, $val, false),
				esc_html($label)
			);
		}
		echo '</select>';
	}

	/**
	 * Render admin settings page.
	 */
	public function render_page()
	{
		if (!current_user_can('manage_woocommerce')) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__('Cấu hình BQK E-Commerce Suite', 'bqk-ecommerce-suite'); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields(self::PAGE_SLUG);
				do_settings_sections(self::PAGE_SLUG);
				submit_button(__('Lưu cấu hình', 'bqk-ecommerce-suite'));
				?>
			</form>
		</div>
		<?php
	}
}
