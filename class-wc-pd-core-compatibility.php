<?php
/**
 * Loads WC_PD_Core_Compatibility for code that uses the path from before 3.0.
 *
 * During an update, OPcache can still run the main file of the old version, which loads this path.
 *
 * @package  WooCommerce Product Dependencies
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-wc-pd-core-compatibility.php';
