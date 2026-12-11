<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Thin HTTP client for the SMSBoosting REST API.
 *
 * Only endpoints that actually exist are used here. All five are POST with a
 * JSON body, authenticated with a Bearer interface key, and return a Jeecg
 * envelope (success / code / message / result).
 *
 * Recipient numbers are E.164 digits WITHOUT the leading plus.
 */
class SMSBoosting_API {

	/** @var string */
	private $base_url;

	/** @var string */
	private $api_key;

	/** @var int */
	private $timeout;

	/** @var WP_Error|null */
	private $last_error;

	public function __construct( $base_url, $api_key, $timeout = 10 ) {
		$this->base_url = rtrim( (string) $base_url, '/' );
		$this->api_key  = (string) $api_key;
		$this->timeout  = max( 1, (int) $timeout );
	}

	/** Endpoint paths, overridable via `smsboosting_paths` filter. */
	public function paths() {
		return apply_filters(
			'smsboosting_paths',
			array(
				'balance'   => '/balance',
				'send'      => '/messages/simple',
				'send_bulk' => '/messages',
				'status'    => '/status',
				'history'   => '/history',
			)
		);
	}

	/** Configured? */
	public function is_ready() {
		return '' !== $this->base_url && '' !== $this->api_key;
	}

	/** Query account balance. Returns array|WP_Error. */
	public function get_balance() {
		return $this->request( $this->paths()['balance'], array() );
	}

	/**
	 * Send one SMS.
	 *
	 * @param string $numbers E.164 digits WITHOUT leading plus, e.g. 12025550123.
	 * @param string $content Exact message text.
	 * @param array  $args    Optional 'smstype'.
	 * @return array|WP_Error
	 */
	public function send_message( $numbers, $content, $args = array() ) {
		$numbers = $this->normalize_number( $numbers );
		if ( '' === $numbers ) {
			$this->last_error = new WP_Error( 'smsboosting_bad_number', 'Recipient must be E.164 digits without leading +.' );
			return $this->last_error;
		}
		$body = array(
			'numbers' => $numbers,
			'content' => (string) $content,
		);
		if ( isset( $args['smstype'] ) && '' !== $args['smstype'] ) {
			$body['smstype'] = $args['smstype'];
		}
		return $this->request( $this->paths()['send'], $body );
	}

	/**
	 * Send a batch of personalized messages.
	 *
	 * @param array $messages List of array( 'numbers' => ..., 'content' => ..., 'smstype' => optional ).
	 * @return array|WP_Error
	 */
	public function send_bulk( $messages ) {
		$smsarray = array();
		foreach ( (array) $messages as $m ) {
			$numbers = $this->normalize_number( isset( $m['numbers'] ) ? $m['numbers'] : ( isset( $m['to'] ) ? $m['to'] : '' ) );
			$content = isset( $m['content'] ) ? $m['content'] : ( isset( $m['body'] ) ? $m['body'] : '' );
			if ( '' === $numbers || '' === $content ) {
				continue;
			}
			$item = array(
				'numbers' => $numbers,
				'content' => (string) $content,
			);
			if ( isset( $m['smstype'] ) && '' !== $m['smstype'] ) {
				$item['smstype'] = $m['smstype'];
			}
			$smsarray[] = $item;
		}
		if ( empty( $smsarray ) ) {
			$this->last_error = new WP_Error( 'smsboosting_empty_batch', 'No valid messages to send.' );
			return $this->last_error;
		}
		return $this->request( $this->paths()['send_bulk'], array( 'smsarray' => $smsarray ) );
	}

	/** Look up delivery status by comma-separated query IDs. */
	public function get_status( $ids ) {
		return $this->request( $this->paths()['status'], array( 'ids' => (string) $ids ) );
	}

	/** Page through send history. */
	public function get_history( $page_no = 1, $limit = 20 ) {
		return $this->request(
			$this->paths()['history'],
			array(
				'pageNo' => max( 1, (int) $page_no ),
				'limit'  => max( 1, (int) $limit ),
			)
		);
	}

	/** Strip formatting and a leading + so the number matches the API contract. */
	private function normalize_number( $number ) {
		$n = preg_replace( '/\D/', '', (string) $number );
		return ( strlen( $n ) >= 6 && strlen( $n ) <= 15 ) ? $n : '';
	}

	/** Last transport error, if any. */
	public function last_error() {
		return $this->last_error;
	}

	/** Core request. Every real endpoint is POST with a JSON body. */
	private function request( $path, $body ) {
		$this->last_error = null;

		if ( ! $this->is_ready() ) {
			$this->last_error = new WP_Error( 'smsboosting_not_configured', 'Gateway endpoint or key is not configured.' );
			return $this->last_error;
		}

		$args = array(
			'method'  => 'POST',
			'timeout' => $this->timeout,
			'headers' => array(
				'Authorization' => 'Bearer ' . $this->api_key,
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		);

		$response = wp_remote_request( $this->base_url . $path, $args );
		if ( is_wp_error( $response ) ) {
			$this->last_error = $response;
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );
		if ( $code < 200 || $code >= 300 ) {
			$message = is_array( $data ) && isset( $data['message'] ) ? $data['message'] : 'Gateway returned HTTP ' . $code;
			$this->last_error = new WP_Error( 'smsboosting_http_' . $code, $message );
			return $this->last_error;
		}
		if ( is_array( $data ) && isset( $data['success'] ) && false === $data['success'] ) {
			$message = isset( $data['message'] ) ? $data['message'] : 'Gateway reported a failure.';
			$this->last_error = new WP_Error( 'smsboosting_api_error', $message );
			return $this->last_error;
		}
		return is_array( $data ) ? $data : array( 'raw' => $raw );
	}
}
