<?php
/**
 * Uninstall handler for QuillPress Companion.
 *
 * @package QuillPress_Companion
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'quillpress_companion_options' );
