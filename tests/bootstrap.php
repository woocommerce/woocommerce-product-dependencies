<?php
/**
 * Bootstrap class
 *
 * @package  WooCommerce Product Dependencies
 * @since    x.x.x
 */

use Automattic\WooCommerce\ExtensionTools\Testing\Test_Bootstrap;

/**
 * The test suite bootstrap.
 *
 * @version x.x.x
 */
class WC_PD_Unit_Tests_Bootstrap {

	/**
	 * The plugin directory.
	 *
	 * @var string
	 */
	private $plugin_dir;

	/**
	 * The WC core directory.
	 *
	 * @var string
	 */
	private $wc_core_dir;

	/**
	 * Loads WordPress, WooCommerce and the plugin.
	 */
	public function __construct() {

		$this->plugin_dir  = dirname( __DIR__ );
		$this->wc_core_dir = getenv( 'WC_CORE_DIR' ) ? getenv( 'WC_CORE_DIR' ) : '/tmp/woocommerce';
		$wp_tests_dir      = getenv( 'WP_TESTS_DIR' ) ? getenv( 'WP_TESTS_DIR' ) : '/tmp/wordpress-tests-lib';

		define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $this->plugin_dir . '/vendor/yoast/phpunit-polyfills' );

		$this->configure_errors();

		require_once $wp_tests_dir . '/includes/functions.php';

		tests_add_filter( 'muplugins_loaded', array( $this, 'load_plugins' ) );

		tests_add_filter( 'after_setup_theme', array( $this, 'install_wc' ), 100 );

		// Load the WP testing environment.
		require_once $wp_tests_dir . '/includes/bootstrap.php';

		$this->includes();

		// Re-initialize dependency injection, this needs to be the last operation after everything else is in place.
		Test_Bootstrap::initialize_test_container( true );

		$this->configure_order_storage();
	}

	/**
	 * Returns the order storage requested for this test run.
	 *
	 * @return string Either `cpt` or `hpos`.
	 * @throws RuntimeException When the requested storage is invalid.
	 */
	public static function get_order_storage() {
		$storage = getenv( 'WC_PD_TEST_ORDER_STORAGE' );
		if ( ! $storage ) {
			// The shared PHPUnit runner passes WC_ORDER_DATASTORE to wp-env.
			$storage = getenv( 'WC_ORDER_DATASTORE' );
		}
		if ( ! $storage ) {
			$storage = 'cpt';
		}

		if ( ! in_array( $storage, array( 'cpt', 'hpos' ), true ) ) {
			throw new RuntimeException( 'WC_PD_TEST_ORDER_STORAGE or WC_ORDER_DATASTORE must be cpt or hpos.' );
		}

		return $storage;
	}

	/**
	 * Select and verify the order storage used by this test run.
	 *
	 * @throws RuntimeException When the requested storage is invalid or inactive.
	 */
	private function configure_order_storage() {
		// Storage is chosen below. Without this, WooCommerce can switch an empty shop to
		// HPOS later in the run (e.g. on admin_init in AJAX tests).
		add_filter( 'woocommerce_enable_hpos_by_default_for_new_shops', '__return_false' );

		$storage = self::get_order_storage();

		if ( 'hpos' === $storage ) {
			wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\DataSynchronizer::class )->create_database_tables();
		}

		update_option( 'woocommerce_custom_orders_table_data_sync_enabled', 'no' );
		update_option( 'woocommerce_custom_orders_table_enabled', 'hpos' === $storage ? 'yes' : 'no' );

		if ( ( 'hpos' === $storage ) !== \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ) {
			throw new RuntimeException( 'The requested order storage is not active.' );
		}

		echo 'Order storage: ' . esc_html( $storage ) . PHP_EOL;
	}

	/**
	 * Configures the PHP error settings.
	 */
	private function configure_errors() {

		// phpcs:ignore WordPress.PHP.IniSet.display_errors_Disallowed
		ini_set( 'display_errors', 'on' );
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.prevent_path_disclosure_error_reporting, WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_error_reporting
		error_reporting( E_ALL );
	}

	/**
	 * Loads the required files.
	 */
	private function includes() {

		$wc_tests_dir = $this->wc_core_dir . '/tests/legacy';

		// Load WC Helper functions/Frameworks and Factories.
		Test_Bootstrap::load_core_test_cases( $wc_tests_dir );
		require_once $wc_tests_dir . '/framework/class-wc-mock-session-handler.php';
		require_once $wc_tests_dir . '/framework/class-wc-unit-test-factory.php';
		require_once $wc_tests_dir . '/framework/helpers/class-wc-helper-product.php';

		// Test cases.
		require_once __DIR__ . '/framework/class-wc-pd-test-case.php';
	}

	/**
	 * Loads the required plugins, including the plugin we're testing.
	 */
	public function load_plugins() {
		require_once $this->wc_core_dir . '/woocommerce.php';
		require_once $this->plugin_dir . '/woocommerce-product-dependencies.php';
	}

	/**
	 * Install WooCommerce after the test environment has been loaded.
	 */
	public function install_wc() {

		// Clean existing install first.
		define( 'WP_UNINSTALL_PLUGIN', true );
		define( 'WC_REMOVE_ALL_DATA', true );
		include $this->wc_core_dir . '/uninstall.php';

		echo 'Installing WooCommerce...' . PHP_EOL;
		WC_Install::install();

		// Reload capabilities after install, see https://core.trac.wordpress.org/ticket/28374 .
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['wp_roles'] = null;
		wp_roles();
	}
}

new WC_PD_Unit_Tests_Bootstrap();
