<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Settings page under Settings → SMSBoosting. */
class SMSBoosting_Admin {

	/** @var SMSBoosting_Admin|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	public function add_page() {
		add_options_page(
			__( 'SMSBoosting', 'smsboosting' ),
			__( 'SMSBoosting', 'smsboosting' ),
			'manage_options',
			'smsboosting',
			array( $this, 'render_page' )
		);
	}

	public function register_settings() {
		register_setting( 'smsboosting_settings', 'smsboosting_base_url', array(
			'type'              => 'string',
			'sanitize_callback' => 'esc_url_raw',
		) );
		register_setting( 'smsboosting_settings', 'smsboosting_api_key', array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		) );
		register_setting( 'smsboosting_settings', 'smsboosting_timeout', array(
			'type'              => 'integer',
			'sanitize_callback' => 'absint',
		) );
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$ready = smsboosting_api()->is_ready();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'SMSBoosting', 'smsboosting' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Connect this site to the SMSBoosting REST API to send transactional messages. Endpoint and key are supplied by the site owner; commercial terms are handled directly.', 'smsboosting' ); ?>
			</p>
			<?php if ( $ready ) : ?>
				<p><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Gateway configured.', 'smsboosting' ); ?></p>
			<?php else : ?>
				<p><span class="dashicons dashicons-warning"></span> <?php esc_html_e( 'Gateway not configured yet.', 'smsboosting' ); ?></p>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'smsboosting_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="smsboosting_base_url"><?php esc_html_e( 'Gateway base URL', 'smsboosting' ); ?></label></th>
						<td><input type="url" id="smsboosting_base_url" name="smsboosting_base_url" class="regular-text" value="<?php echo esc_attr( get_option( 'smsboosting_base_url', '' ) ); ?>" placeholder="https://your-gateway.example" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="smsboosting_api_key"><?php esc_html_e( 'API key', 'smsboosting' ); ?></label></th>
						<td><input type="password" id="smsboosting_api_key" name="smsboosting_api_key" class="regular-text" value="<?php echo esc_attr( get_option( 'smsboosting_api_key', '' ) ); ?>" autocomplete="off" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="smsboosting_timeout"><?php esc_html_e( 'Request timeout (s)', 'smsboosting' ); ?></label></th>
						<td><input type="number" id="smsboosting_timeout" name="smsboosting_timeout" min="1" max="60" value="<?php echo esc_attr( get_option( 'smsboosting_timeout', 10 ) ); ?>" /></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<h2><?php esc_html_e( 'Getting started', 'smsboosting' ); ?></h2>
			<p>
				<?php esc_html_e( 'Need gateway credentials or integration examples?', 'smsboosting' ); ?>
				<a href="https://smsboosting.com" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Visit SMSBoosting', 'smsboosting' ); ?></a>
			</p>
			<h2><?php esc_html_e( 'Usage', 'smsboosting' ); ?></h2>
			<p><?php esc_html_e( 'Send a message from PHP with smsboosting_api()->send_message( $numbers, $content ). Numbers are E.164 digits without a leading +.', 'smsboosting' ); ?></p>
			<?php if ( smsboosting_woocommerce_active() ) : ?>
				<p><?php esc_html_e( 'WooCommerce detected. Configure order notifications under WooCommerce → Settings → SMSBoosting.', 'smsboosting' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}
}
