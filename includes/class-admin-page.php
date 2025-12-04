<?php
/**
 * Admin Page Renderer
 *
 * @package WP_Monaco_Editor
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin Page class
 */
class WP_Monaco_Admin_Page {
    
    /**
     * Single instance
     *
     * @var WP_Monaco_Admin_Page
     */
    private static $instance = null;
    
    /**
     * Get instance
     *
     * @return WP_Monaco_Admin_Page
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
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }
    
    /**
     * Enqueue assets
     *
     * @param string $hook Current admin page hook
     */
    public function enqueue_assets( $hook ) {
        // Only load on our page
        if ( $hook !== 'toplevel_page_wp-monaco-editor' ) {
            return;
        }
        
        // Monaco Editor
        wp_enqueue_script(
            'monaco-editor-loader',
            'https://cdn.jsdelivr.net/npm/monaco-editor@0.45.0/min/vs/loader.js',
            array(),
            '0.45.0',
            true
        );
        
        // Our scripts
        wp_enqueue_script(
            'wp-monaco-api-client',
            WP_MONACO_PLUGIN_URL . 'assets/js/api-client.js',
            array( 'jquery' ),
            WP_MONACO_VERSION,
            true
        );
        
        // Pass config to JavaScript - MUST be on first script
        $settings = get_option( 'wp_monaco_settings', array() );
        
        wp_localize_script( 'wp-monaco-api-client', 'wpMonacoConfig', array(
            'apiUrl' => rest_url( 'wp-monaco/v1/fs' ),
            'nonce' => wp_create_nonce( 'wp_rest' ),
            'allowedFolders' => isset( $settings['allowed_folders'] ) ? $settings['allowed_folders'] : array(),
            'theme' => isset( $settings['editor_theme'] ) ? $settings['editor_theme'] : 'vs-dark',
            'fontSize' => isset( $settings['font_size'] ) ? $settings['font_size'] : 14,
            'autoSave' => isset( $settings['auto_save'] ) ? $settings['auto_save'] : true,
            'autoSaveDelay' => isset( $settings['auto_save_delay'] ) ? $settings['auto_save_delay'] : 1000,
            'allowedOperations' => isset( $settings['allowed_operations'] ) ? $settings['allowed_operations'] : array(),
        ) );
        
        wp_enqueue_script(
            'wp-monaco-file-explorer',
            WP_MONACO_PLUGIN_URL . 'assets/js/file-explorer.js',
            array( 'jquery', 'wp-monaco-api-client' ),
            WP_MONACO_VERSION,
            true
        );
        
        wp_enqueue_script(
            'wp-monaco-editor',
            WP_MONACO_PLUGIN_URL . 'assets/js/monaco-editor.js',
            array( 'jquery', 'monaco-editor-loader', 'wp-monaco-api-client', 'wp-monaco-file-explorer' ),
            WP_MONACO_VERSION,
            true
        );
        
        // Styles
        wp_enqueue_style(
            'wp-monaco-admin',
            WP_MONACO_PLUGIN_URL . 'assets/css/admin-page.css',
            array(),
            WP_MONACO_VERSION
        );
    }
    
    /**
     * Render page
     */
    public function render() {
        ?>
        <div class="wrap wp-monaco-wrap">
            <div class="wp-monaco-container">
                <div class="wp-monaco-sidebar">
                    <div class="wp-monaco-sidebar-header">
                        <h2><?php esc_html_e( 'File Explorer', 'wp-monaco-editor' ); ?></h2>
                        <div class="wp-monaco-sidebar-actions">
                            <button class="button button-small wp-monaco-refresh" title="<?php esc_attr_e( 'Refresh', 'wp-monaco-editor' ); ?>">
                                <span class="dashicons dashicons-update"></span>
                            </button>
                        </div>
                    </div>
                    <div class="wp-monaco-file-tree" id="wp-monaco-file-tree">
                        <div class="wp-monaco-loading">
                            <span class="spinner is-active"></span>
                            <p><?php esc_html_e( 'Loading files...', 'wp-monaco-editor' ); ?></p>
                        </div>
                    </div>
                </div>
                <div class="wp-monaco-main">
                    <div class="wp-monaco-tabs" id="wp-monaco-tabs">
                        <div class="wp-monaco-welcome">
                            <div class="wp-monaco-welcome-content">
                                <span class="dashicons dashicons-editor-code"></span>
                                <h2><?php esc_html_e( 'Welcome to Monaco Editor', 'wp-monaco-editor' ); ?></h2>
                                <p><?php esc_html_e( 'Select a file from the explorer to start editing', 'wp-monaco-editor' ); ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="wp-monaco-editor-container" id="wp-monaco-editor-container">
                        <!-- Monaco Editor will be initialized here -->
                    </div>
                    <div class="wp-monaco-statusbar">
                        <div class="wp-monaco-statusbar-left">
                            <span class="wp-monaco-file-info" id="wp-monaco-file-info"></span>
                        </div>
                        <div class="wp-monaco-statusbar-right">
                            <span class="wp-monaco-cursor-position" id="wp-monaco-cursor-position">Ln 1, Col 1</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
