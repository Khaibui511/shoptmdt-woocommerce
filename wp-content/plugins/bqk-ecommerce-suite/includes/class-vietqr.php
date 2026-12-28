<?php
/**
 * Dynamic VietQR rendering & REST API endpoint.
 */

if (!defined('ABSPATH')) {
	exit;
}

class BQK_VietQR
{
	const REST_NAMESPACE = 'bqk/v1';

	/**
	 * @var BQK_Settings
	 */
	private $settings;

	public function __construct(BQK_Settings $settings)
	{
		$this->settings = $settings;
	}

	/**
	 * Register WordPress & WooCommerce hooks.
	 */
	public function register()
	{
		add_action('woocommerce_thankyou_bacs', array($this, 'render_thankyou_qr'), 5);
		add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
		add_action('rest_api_init', array($this, 'register_rest_routes'));
	}

	/**
	 * Enqueue frontend assets only on order-received page.
	 */
	public function enqueue_assets()
	{
		if (!function_exists('is_order_received_page') || !is_order_received_page()) {
			return;
		}

		wp_enqueue_style(
			'bqk-vietqr',
			BQK_ECOMMERCE_URL . 'assets/css/vietqr.css',
			array(),
			BQK_ECOMMERCE_VERSION
		);

		wp_enqueue_script(
			'bqk-vietqr',
			BQK_ECOMMERCE_URL . 'assets/js/vietqr.js',
			array(),
			BQK_ECOMMERCE_VERSION,
			true
		);
	}

	/**
	 * Build a VietQR image URL from bank info and order details.
	 *
	 * @param string $bank_id
	 * @param string $account_no
	 * @param string $account_name
	 * @param int    $amount
	 * @param string $transfer_note
	 * @param string $template
	 * @return string
	 */
	public static function build_qr_url($bank_id, $account_no, $account_name, $amount, $transfer_note, $template = 'compact2')
	{
		$bank_id      = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $bank_id));
		$account_no   = preg_replace('/[^a-zA-Z0-9]/', '', (string) $account_no);
		$template     = in_array($template, array('compact2', 'compact', 'qr_only'), true) ? $template : 'compact2';
		$amount       = max(0, (int) round($amount));
		$transfer_note = (string) $transfer_note;

		return 'https://img.vietqr.io/image/'
			. $bank_id . '-' . $account_no . '-' . $template . '.png'
			. '?amount=' . $amount
			. '&addInfo=' . rawurlencode($transfer_note)
			. '&accountName=' . rawurlencode((string) $account_name);
	}

	/**
	 * Resolve structured VietQR payload for a given WooCommerce order.
	 *
	 * @param WC_Order $order
	 * @return array<string, mixed>
	 */
	public function get_order_qr_payload(WC_Order $order)
	{
		$config        = $this->settings->get_all();
		$amount        = (int) round((float) $order->get_total());
		$transfer_note = 'DH' . $order->get_order_number();

		$qr_url = self::build_qr_url(
			$config['bank_id'],
			$config['account_no'],
			$config['account_name'],
			$amount,
			$transfer_note,
			$config['qr_template']
		);

		return array(
			'order_id'      => $order->get_id(),
			'order_number'  => $order->get_order_number(),
			'status'        => $order->get_status(),
			'amount'        => $amount,
			'currency'      => $order->get_currency(),
			'transfer_note' => $transfer_note,
			'bank_id'       => $config['bank_id'],
			'account_no'    => $config['account_no'],
			'account_name'  => $config['account_name'],
			'qr_url'        => $qr_url,
		);
	}

	/**
	 * Display dynamic VietQR card on WooCommerce BACS thank-you page.
	 *
	 * @param int $order_id
	 */
	public function render_thankyou_qr($order_id)
	{
		$order = wc_get_order($order_id);
		if (!$order || !$order->has_status('on-hold')) {
			return;
		}

		$data = $this->get_order_qr_payload($order);
		?>
		<section class="bqk-vietqr-card">
			<h3 class="bqk-vietqr-title"><?php echo esc_html__('Quét mã VietQR để thanh toán', 'bqk-ecommerce-suite'); ?></h3>
			<p class="bqk-vietqr-subtitle">
				<?php echo esc_html__('Mở ứng dụng ngân hàng bất kỳ để quét mã (số tiền và nội dung đã được điền tự động):', 'bqk-ecommerce-suite'); ?>
			</p>
			<img
				class="bqk-vietqr-image"
				src="<?php echo esc_url($data['qr_url']); ?>"
				alt="<?php echo esc_attr(sprintf(__('Mã VietQR Đơn hàng #%s', 'bqk-ecommerce-suite'), $data['order_number'])); ?>"
			/>
			<div class="bqk-vietqr-meta">
				<div class="bqk-vietqr-row">
					<span><?php echo esc_html__('Số tiền:', 'bqk-ecommerce-suite'); ?></span>
					<strong class="bqk-vietqr-amount"><?php echo wp_kses_post(wc_price($data['amount'])); ?></strong>
					<button type="button" class="bqk-copy-btn" data-copy="<?php echo esc_attr((string) $data['amount']); ?>">
						<?php echo esc_html__('Sao chép', 'bqk-ecommerce-suite'); ?>
					</button>
				</div>
				<div class="bqk-vietqr-row">
					<span><?php echo esc_html__('Nội dung:', 'bqk-ecommerce-suite'); ?></span>
					<strong class="bqk-vietqr-note"><?php echo esc_html($data['transfer_note']); ?></strong>
					<button type="button" class="bqk-copy-btn" data-copy="<?php echo esc_attr($data['transfer_note']); ?>">
						<?php echo esc_html__('Sao chép', 'bqk-ecommerce-suite'); ?>
					</button>
				</div>
				<div class="bqk-vietqr-account">
					<?php
					printf(
						'%s: <strong>%s</strong> · %s (%s)',
						esc_html__('Chủ tài khoản', 'bqk-ecommerce-suite'),
						esc_html($data['account_name']),
						esc_html($data['account_no']),
						esc_html(strtoupper($data['bank_id']))
					);
					?>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Register REST API routes.
	 */
	public function register_rest_routes()
	{
		register_rest_route(
			self::REST_NAMESPACE,
			'/health',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array($this, 'rest_health'),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/orders/(?P<id>\d+)/vietqr',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array($this, 'rest_get_order_vietqr'),
				'permission_callback' => array($this, 'rest_check_order_access'),
				'args'                => array(
					'id'  => array(
						'validate_callback' => function ($param) {
							return is_numeric($param) && (int) $param > 0;
						},
					),
					'key' => array(
						'required'          => false,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Public health-check endpoint reporting active plugin rules (no secrets exposed).
	 *
	 * @return WP_REST_Response
	 */
	public function rest_health()
	{
		$config = $this->settings->get_all();
		return rest_ensure_response(
			array(
				'status'                  => 'ok',
				'plugin'                  => 'bqk-ecommerce-suite',
				'version'                 => BQK_ECOMMERCE_VERSION,
				'cod_limit_enabled'       => (bool) $config['cod_limit_enabled'],
				'cod_max_amount'          => (int) $config['cod_max_amount'],
				'hide_flat_rate_on_free'  => (bool) $config['hide_flat_rate_on_free'],
			)
		);
	}

	/**
	 * Verify caller owns the order (via WooCommerce order key) or can manage WooCommerce.
	 *
	 * @param WP_REST_Request $request
	 * @return bool|WP_Error
	 */
	public function rest_check_order_access(WP_REST_Request $request)
	{
		if (current_user_can('manage_woocommerce')) {
			return true;
		}

		$order = wc_get_order((int) $request['id']);
		if (!$order) {
			return new WP_Error('bqk_order_not_found', __('Không tìm thấy đơn hàng.', 'bqk-ecommerce-suite'), array('status' => 404));
		}

		$provided_key = (string) $request->get_param('key');
		if ('' === $provided_key || !hash_equals($order->get_order_key(), $provided_key)) {
			return new WP_Error('bqk_forbidden', __('Thiếu hoặc sai order key.', 'bqk-ecommerce-suite'), array('status' => 403));
		}

		return true;
	}

	/**
	 * Return VietQR metadata for an authorized WooCommerce order.
	 *
	 * @param WP_REST_Request $request
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_get_order_vietqr(WP_REST_Request $request)
	{
		$order = wc_get_order((int) $request['id']);
		if (!$order) {
			return new WP_Error('bqk_order_not_found', __('Không tìm thấy đơn hàng.', 'bqk-ecommerce-suite'), array('status' => 404));
		}

		return rest_ensure_response($this->get_order_qr_payload($order));
	}
}
