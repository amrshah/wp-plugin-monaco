<?php
/**
 * Plugin Name: WP Monaco Editor
 * Plugin URI: https://github.com/yourusername/wp-monaco-editor
 * Description: A powerful code editor for WordPress admin using Monaco Editor. Edit theme and plugin files with syntax highlighting, IntelliSense, and modern editor features.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-monaco-editor
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'WP_MONACO_VERSION', '1.0.0' );
define( 'WP_MONACO_PLUGIN_FILE', __FILE__ );
define( 'WP_MONACO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_MONACO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WP_MONACO_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class
 */
class WP_Monaco_Editor {
    
    /**
     * Single instance of the class
     *
     * @var WP_Monaco_Editor
     */
    private static $instance = null;
    
    /**
     * Get single instance
     *
     * @return WP_Monaco_Editor
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        register_activation_hook( WP_MONACO_PLUGIN_FILE, array( $this, 'activate' ) );
        register_deactivation_hook( WP_MONACO_PLUGIN_FILE, array( $this, 'deactivate' ) );
        
        add_action( 'plugins_loaded', array( $this, 'init' ) );
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        // Autoload classes
        spl_autoload_register( array( $this, 'autoload' ) );
    }
    
    /**
     * Autoload classes
     *
     * @param string $class Class name
     */
    public function autoload( $class ) {
        // Only autoload our classes
        if ( strpos( $class, 'WP_Monaco_' ) !== 0 ) {
            return;
        }
        
        // Convert class name to file path
        $class_file = strtolower( str_replace( '_', '-', $class ) );
        $class_file = str_replace( 'wp-monaco-', '', $class_file );
        $file = WP_MONACO_PLUGIN_DIR . 'includes/class-' . $class_file . '.php';
        
        if ( file_exists( $file ) ) {
            require_once $file;
        }
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain
        load_plugin_textdomain( 'wp-monaco-editor', false, dirname( WP_MONACO_PLUGIN_BASENAME ) . '/languages' );
        
        // Initialize components
        if ( is_admin() ) {
            WP_Monaco_Admin_Menu::instance();
            WP_Monaco_Settings::instance();
        }
        
        // Initialize REST API
        WP_Monaco_Filesystem_API::instance();
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create default settings
        $default_settings = array(
            'allowed_folders' => array(
                'wp-content/themes',
                'wp-content/plugins',
            ),
            'allowed_capability' => 'manage_options',
            'allowed_operations' => array(
                'read' => true,
                'write' => true,
                'delete' => false,
                'rename' => true,
                'mkdir' => true,
            ),
            'editor_theme' => 'vs-dark',
            'font_size' => 14,
            'auto_save' => true,
            'auto_save_delay' => 1000,
        );
        
        add_option( 'wp_monaco_settings', $default_settings );
        
        // Flush rewrite rules for REST API
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }
}

/**
 * Initialize the plugin
 */
function wp_monaco_editor() {
    return WP_Monaco_Editor::instance();
}

// Start the plugin
wp_monaco_editor();
