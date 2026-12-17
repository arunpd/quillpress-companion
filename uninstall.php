<?php
/**
 * Uninstall handler for QuillBridge Companion.
 *
 * @package QuillBridge_Companion
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'quillbridge_companion_options' );
delete_option( 'quillpress_companion_options' );
