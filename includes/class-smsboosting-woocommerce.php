<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce integration: order-status SMS notices.
 *
 * Loaded only when WooCommerce is active. Every notice is opt-in per status
 * and no-ops until the gateway is configured in Settings -> SMSBoosting.
 * Templates are plain text; commercial terms are never embedded here.
 */
class SMSBoosting_WooCommerce {

	/** @var SMSBoosting_WooCommerce|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		foreach ( $this->statuses() as $status ) {
			add_action( 'woocommerce_order_status_' . $status, array( $this, 'status_notice' ), 10, 1 );
		}
		add_action( 'woocommerce_new_order', array( $this, 'new_order_notice' ), 10, 1 );
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'add_tab' ), 50 );
		add_action( 'woocommerce_settings_tabs_smsboosting', array( $this, 'render_tab' ) );
		add_action( 'woocommerce_update_options_smsboosting', array( $this, 'save_tab' ) );
	}

	/** Order states we can notify on. */
	public function statuses() {
		return array( 'pending', 'processing', 'completed', 'on-hold', 'cancelled', 'failed', 'refunded' );
	}

	/** Default templates. No prices, no rate claims, no competitor references. */
	public function default_templates() {
		return array(
			'new_order'  => 'Hi {customer_name}, we received your order {order_number}. Thank you! - {store_name}',
			'pending'    => 'Hi {customer_name}, your order {order_number} is pending. We will update you shortly. - {store_name}',
			'processing' => 'Hi {customer_name}, your order {order_number} is being prepared. - {store_name}',
			'completed'  => 'Hi {customer_name}, your order {order_number} is complete. Thank you! - {store_name}',
			'on-hold'    => 'Hi {customer_name}, your order {order_number} is on hold. We will contact you soon. - {store_name}',
			'cancelled'  => 'Hi {customer_name}, your order {order_number} was cancelled. Questions? Contact us. - {store_name}',
			'failed'     => 'Hi {customer_name}, payment for order {order_number} did not go through. Please retry. - {store_name}',
			'refunded'   => 'Hi {customer_name}, your order {order_number} was refunded. - {store_name}',
		);
	}

	/** New order -> SMS. */
	public function new_order_notice( $order_id ) {
		$this->send( $order_id, 'new_order' );
	}

	/** Status change -> SMS. */
	public function status_notice( $order_id ) {
		$action = current_action();
		$status = str_replace( 'woocommerce_order_status_', '', $action );
		if ( '' !== $status ) {
			$this->send( $order_id, $status );
		}
	}

	/** Add a WooCommerce -> Settings tab. */
	public function add_tab( $tabs ) {
		$tabs['smsboosting'] = __( 'SMSBoosting', 'smsboosting' );
		return $tabs;
	}

	/** Render settings tab. */
	public function render_tab() {
		woocommerce_admin_fields( $this->settings_fields() );
	}

	/** Save settings tab. */
	public function save_tab() {
		woocommerce_update_options( $this->settings_fields() );
	}

	/** WooCommerce settings API field definitions. */
	private function settings_fields() {
		$defaults = $this->default_templates();
		$fields   = array(
			array(
				'name' => __( 'Order notifications', 'smsboosting' ),
				'type' => 'title',
				'desc' => __( 'Send an SMS to the customer when an order reaches each state. Available placeholders: {customer_name}, {order_number}, {order_total}, {store_name}. Each notice is off until enabled.', 'smsboosting' ),
				'id'   => 'smsboosting_woo_options',
			),
		);

		$fields[] = array(
			'name'    => __( 'New order - enabled', 'smsboosting' ),
			'id'      => 'smsboosting_woo_new_order_enabled',
			'type'    => 'checkbox',
			'default' => 'no',
		);
		$fields[] = array(
			'name'    => __( 'New order - message', 'smsboosting' ),
			'id'      => 'smsboosting_woo_tpl_new_order',
			'type'    => 'textarea',
			'css'     => 'width:520px;height:70px;',
			'default' => $defaults['new_order'],
		);

		foreach ( $this->statuses() as $status ) {
			$label = ucfirst( str_replace( '-', ' ', $status ) );
			/* translators: %s: order status label, e.g. "Completed". */
			$enabled_label = sprintf( __( '%s - enabled', 'smsboosting' ), $label );
			$fields[] = array(
				'name'    => $enabled_label,
				'id'      => 'smsboosting_woo_' . $status . '_enabled',
				'type'    => 'checkbox',
				'default' => 'no',
			);
			/* translators: %s: order status label, e.g. "Completed". */
			$message_label = sprintf( __( '%s - message', 'smsboosting' ), $label );
			$fields[] = array(
				'name'    => $message_label,
				'id'      => 'smsboosting_woo_tpl_' . $status,
				'type'    => 'textarea',
				'css'     => 'width:520px;height:70px;',
				'default' => isset( $defaults[ $status ] ) ? $defaults[ $status ] : '',
			);
		}

		$fields[] = array( 'type' => 'sectionend', 'id' => 'smsboosting_woo_options' );
		return $fields;
	}

	/** Compose and send one notice. */
	private function send( $order_id, $key ) {
		if ( ! function_exists( 'smsboosting_api' ) || ! smsboosting_api()->is_ready() ) {
			return;
		}
		if ( 'yes' !== get_option( 'smsboosting_woo_' . $key . '_enabled', 'no' ) ) {
			return;
		}

		$tpl = get_option( 'smsboosting_woo_tpl_' . $key, '' );
		if ( ! is_string( $tpl ) || '' === trim( $tpl ) ) {
			$defaults = $this->default_templates();
			$tpl      = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
		}
		if ( '' === trim( $tpl ) ) {
			return;
		}

		if ( ! function_exists( 'wc_get_order' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$phone = $this->to_e164( $order->get_billing_phone(), $order->get_billing_country() );
		if ( '' === $phone ) {
			return;
		}

		$text = strtr(
			$tpl,
			array(
				'{customer_name}' => $order->get_billing_first_name(),
				'{order_number}'  => $order->get_order_number(),
				'{order_total}'   => $order->get_formatted_order_total(),
				'{store_name}'    => get_bloginfo( 'name' ),
			)
		);

		smsboosting_api()->send_message( $phone, $text );
	}

	/** Normalize a WooCommerce billing phone to E.164. */
	private function to_e164( $phone, $country = '' ) {
		$phone = trim( (string) $phone );
		if ( '' === $phone ) {
			return '';
		}
		if ( '+' === substr( $phone, 0, 1 ) ) {
			return $phone;
		}
		$digits = preg_replace( '/\D/', '', $phone );
		if ( '' === $digits ) {
			return '';
		}
		if ( '' !== $country && class_exists( 'WC_Countries' ) ) {
			$countries = new WC_Countries();
			$code      = $countries->get_calling_code( $country );
			if ( $code ) {
				$code = ( '+' === substr( $code, 0, 1 ) ) ? $code : '+' . $code;
				return $code . ltrim( $digits, '0' );
			}
		}
		return '+' . $digits;
	}
}
