<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'smsboosting_base_url' );
delete_option( 'smsboosting_api_key' );
delete_option( 'smsboosting_timeout' );
