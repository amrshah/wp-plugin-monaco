<?php
/**
 * Admin Menu Integration
 *
 * @package WP_Monaco_Editor
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin Menu class
 */
class WP_Monaco_Admin_Menu {
    
    /**
     * Single instance
     *
     * @var WP_Monaco_Admin_Menu
     */
    private static $instance = null;
    
    /**
     * Get instance
     *
     * @return WP_Monaco_Admin_Menu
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
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
    }
    
    /**
     * Add admin menu
     */
    public function add_menu() {
        $settings = get_option( 'wp_monaco_settings', array() );
        $required_capability = isset( $settings['allowed_capability'] ) ? $settings['allowed_capability'] : 'manage_options';
        
        add_menu_page(
            __( 'Code Editor', 'wp-monaco-editor' ),
            __( 'Code Editor', 'wp-monaco-editor' ),
            $required_capability,
            'wp-monaco-editor',
            array( $this, 'render_page' ),
            'dashicons-editor-code',
            80
        );
    }
    
    /**
     * Render editor page
     */
    public function render_page() {
        WP_Monaco_Admin_Page::instance()->render();
    }
}
