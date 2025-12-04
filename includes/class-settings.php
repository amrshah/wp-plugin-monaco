<?php
/**
 * Settings Page
 *
 * @package WP_Monaco_Editor
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Settings class
 */
class WP_Monaco_Settings {
    
    /**
     * Single instance
     *
     * @var WP_Monaco_Settings
     */
    private static $instance = null;
    
    /**
     * Get instance
     *
     * @return WP_Monaco_Settings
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
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }
    
    /**
     * Add settings page
     */
    public function add_settings_page() {
        add_submenu_page(
            'wp-monaco-editor',
            __( 'Editor Settings', 'wp-monaco-editor' ),
            __( 'Settings', 'wp-monaco-editor' ),
            'manage_options',
            'wp-monaco-settings',
            array( $this, 'render_settings_page' )
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        register_setting( 'wp_monaco_settings_group', 'wp_monaco_settings', array(
            'sanitize_callback' => array( $this, 'sanitize_settings' ),
        ) );
        
        // Folder Access Section
        add_settings_section(
            'wp_monaco_folder_access',
            __( 'Folder Access Control', 'wp-monaco-editor' ),
            array( $this, 'render_folder_access_section' ),
            'wp-monaco-settings'
        );
        
        add_settings_field(
            'allowed_folders',
            __( 'Allowed Folders', 'wp-monaco-editor' ),
            array( $this, 'render_allowed_folders_field' ),
            'wp-monaco-settings',
            'wp_monaco_folder_access'
        );
        
        // Security Section
        add_settings_section(
            'wp_monaco_security',
            __( 'Security Settings', 'wp-monaco-editor' ),
            array( $this, 'render_security_section' ),
            'wp-monaco-settings'
        );
        
        add_settings_field(
            'allowed_capability',
            __( 'Required Capability', 'wp-monaco-editor' ),
            array( $this, 'render_capability_field' ),
            'wp-monaco-settings',
            'wp_monaco_security'
        );
        
        add_settings_field(
            'allowed_operations',
            __( 'Allowed Operations', 'wp-monaco-editor' ),
            array( $this, 'render_operations_field' ),
            'wp-monaco-settings',
            'wp_monaco_security'
        );
        
        // Editor Preferences Section
        add_settings_section(
            'wp_monaco_editor_prefs',
            __( 'Editor Preferences', 'wp-monaco-editor' ),
            array( $this, 'render_editor_prefs_section' ),
            'wp-monaco-settings'
        );
        
        add_settings_field(
            'editor_theme',
            __( 'Editor Theme', 'wp-monaco-editor' ),
            array( $this, 'render_theme_field' ),
            'wp-monaco-settings',
            'wp_monaco_editor_prefs'
        );
        
        add_settings_field(
            'font_size',
            __( 'Font Size', 'wp-monaco-editor' ),
            array( $this, 'render_font_size_field' ),
            'wp-monaco-settings',
            'wp_monaco_editor_prefs'
        );
        
        add_settings_field(
            'auto_save',
            __( 'Auto Save', 'wp-monaco-editor' ),
            array( $this, 'render_auto_save_field' ),
            'wp-monaco-settings',
            'wp_monaco_editor_prefs'
        );
    }
    
    /**
     * Sanitize settings
     *
     * @param array $input Input settings
     * @return array Sanitized settings
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();
        
        // Sanitize allowed folders
        if ( isset( $input['allowed_folders'] ) && is_array( $input['allowed_folders'] ) ) {
            $sanitized['allowed_folders'] = array_map( 'sanitize_text_field', $input['allowed_folders'] );
            $sanitized['allowed_folders'] = array_filter( $sanitized['allowed_folders'] );
        } else {
            $sanitized['allowed_folders'] = array();
        }
        
        // Sanitize capability
        $sanitized['allowed_capability'] = isset( $input['allowed_capability'] ) ? sanitize_text_field( $input['allowed_capability'] ) : 'manage_options';
        
        // Sanitize operations
        $sanitized['allowed_operations'] = array(
            'read' => isset( $input['allowed_operations']['read'] ),
            'write' => isset( $input['allowed_operations']['write'] ),
            'delete' => isset( $input['allowed_operations']['delete'] ),
            'rename' => isset( $input['allowed_operations']['rename'] ),
            'mkdir' => isset( $input['allowed_operations']['mkdir'] ),
        );
        
        // Sanitize editor preferences
        $sanitized['editor_theme'] = isset( $input['editor_theme'] ) ? sanitize_text_field( $input['editor_theme'] ) : 'vs-dark';
        $sanitized['font_size'] = isset( $input['font_size'] ) ? absint( $input['font_size'] ) : 14;
        $sanitized['auto_save'] = isset( $input['auto_save'] );
        $sanitized['auto_save_delay'] = isset( $input['auto_save_delay'] ) ? absint( $input['auto_save_delay'] ) : 1000;
        
        return $sanitized;
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Monaco Editor Settings', 'wp-monaco-editor' ); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields( 'wp_monaco_settings_group' );
                do_settings_sections( 'wp-monaco-settings' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Render folder access section
     */
    public function render_folder_access_section() {
        echo '<p>' . esc_html__( 'Configure which folders can be accessed through the editor. All paths are relative to the WordPress root directory.', 'wp-monaco-editor' ) . '</p>';
    }
    
    /**
     * Render allowed folders field
     */
    public function render_allowed_folders_field() {
        $settings = get_option( 'wp_monaco_settings', array() );
        $allowed_folders = isset( $settings['allowed_folders'] ) ? $settings['allowed_folders'] : array();
        
        ?>
        <div id="wp-monaco-allowed-folders">
            <?php foreach ( $allowed_folders as $index => $folder ) : ?>
                <div class="wp-monaco-folder-row">
                    <input type="text" name="wp_monaco_settings[allowed_folders][]" value="<?php echo esc_attr( $folder ); ?>" class="regular-text" />
                    <button type="button" class="button wp-monaco-remove-folder">
                        <span class="dashicons dashicons-no"></span>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="button wp-monaco-add-folder">
            <span class="dashicons dashicons-plus-alt"></span>
            <?php esc_html_e( 'Add Folder', 'wp-monaco-editor' ); ?>
        </button>
        <p class="description">
            <?php esc_html_e( 'Example: wp-content/themes, wp-content/plugins', 'wp-monaco-editor' ); ?>
        </p>
        
        <script>
        jQuery(document).ready(function($) {
            $('.wp-monaco-add-folder').on('click', function() {
                var row = $('<div class="wp-monaco-folder-row">' +
                    '<input type="text" name="wp_monaco_settings[allowed_folders][]" value="" class="regular-text" />' +
                    '<button type="button" class="button wp-monaco-remove-folder">' +
                    '<span class="dashicons dashicons-no"></span>' +
                    '</button>' +
                    '</div>');
                $('#wp-monaco-allowed-folders').append(row);
            });
            
            $(document).on('click', '.wp-monaco-remove-folder', function() {
                $(this).closest('.wp-monaco-folder-row').remove();
            });
        });
        </script>
        <style>
        .wp-monaco-folder-row {
            margin-bottom: 10px;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .wp-monaco-folder-row input {
            flex: 1;
        }
        </style>
        <?php
    }
    
    /**
     * Render security section
     */
    public function render_security_section() {
        echo '<p>' . esc_html__( 'Configure security and access control settings.', 'wp-monaco-editor' ) . '</p>';
    }
    
    /**
     * Render capability field
     */
    public function render_capability_field() {
        $settings = get_option( 'wp_monaco_settings', array() );
        $capability = isset( $settings['allowed_capability'] ) ? $settings['allowed_capability'] : 'manage_options';
        
        ?>
        <select name="wp_monaco_settings[allowed_capability]">
            <option value="manage_options" <?php selected( $capability, 'manage_options' ); ?>><?php esc_html_e( 'Administrator (manage_options)', 'wp-monaco-editor' ); ?></option>
            <option value="edit_themes" <?php selected( $capability, 'edit_themes' ); ?>><?php esc_html_e( 'Edit Themes (edit_themes)', 'wp-monaco-editor' ); ?></option>
            <option value="edit_plugins" <?php selected( $capability, 'edit_plugins' ); ?>><?php esc_html_e( 'Edit Plugins (edit_plugins)', 'wp-monaco-editor' ); ?></option>
        </select>
        <p class="description">
            <?php esc_html_e( 'Users must have this capability to access the editor.', 'wp-monaco-editor' ); ?>
        </p>
        <?php
    }
    
    /**
     * Render operations field
     */
    public function render_operations_field() {
        $settings = get_option( 'wp_monaco_settings', array() );
        $operations = isset( $settings['allowed_operations'] ) ? $settings['allowed_operations'] : array();
        
        $default_operations = array(
            'read' => __( 'Read Files', 'wp-monaco-editor' ),
            'write' => __( 'Write/Edit Files', 'wp-monaco-editor' ),
            'delete' => __( 'Delete Files/Folders', 'wp-monaco-editor' ),
            'rename' => __( 'Rename Files/Folders', 'wp-monaco-editor' ),
            'mkdir' => __( 'Create Folders', 'wp-monaco-editor' ),
        );
        
        foreach ( $default_operations as $op => $label ) {
            $checked = isset( $operations[ $op ] ) && $operations[ $op ];
            ?>
            <label>
                <input type="checkbox" name="wp_monaco_settings[allowed_operations][<?php echo esc_attr( $op ); ?>]" value="1" <?php checked( $checked ); ?> />
                <?php echo esc_html( $label ); ?>
            </label><br />
            <?php
        }
        
        echo '<p class="description">' . esc_html__( 'Select which file operations are allowed.', 'wp-monaco-editor' ) . '</p>';
    }
    
    /**
     * Render editor preferences section
     */
    public function render_editor_prefs_section() {
        echo '<p>' . esc_html__( 'Customize the editor appearance and behavior.', 'wp-monaco-editor' ) . '</p>';
    }
    
    /**
     * Render theme field
     */
    public function render_theme_field() {
        $settings = get_option( 'wp_monaco_settings', array() );
        $theme = isset( $settings['editor_theme'] ) ? $settings['editor_theme'] : 'vs-dark';
        
        ?>
        <select name="wp_monaco_settings[editor_theme]">
            <option value="vs" <?php selected( $theme, 'vs' ); ?>><?php esc_html_e( 'Light', 'wp-monaco-editor' ); ?></option>
            <option value="vs-dark" <?php selected( $theme, 'vs-dark' ); ?>><?php esc_html_e( 'Dark', 'wp-monaco-editor' ); ?></option>
            <option value="hc-black" <?php selected( $theme, 'hc-black' ); ?>><?php esc_html_e( 'High Contrast', 'wp-monaco-editor' ); ?></option>
        </select>
        <?php
    }
    
    /**
     * Render font size field
     */
    public function render_font_size_field() {
        $settings = get_option( 'wp_monaco_settings', array() );
        $font_size = isset( $settings['font_size'] ) ? $settings['font_size'] : 14;
        
        ?>
        <input type="number" name="wp_monaco_settings[font_size]" value="<?php echo esc_attr( $font_size ); ?>" min="10" max="24" />
        <p class="description"><?php esc_html_e( 'Font size in pixels (10-24)', 'wp-monaco-editor' ); ?></p>
        <?php
    }
    
    /**
     * Render auto save field
     */
    public function render_auto_save_field() {
        $settings = get_option( 'wp_monaco_settings', array() );
        $auto_save = isset( $settings['auto_save'] ) && $settings['auto_save'];
        $auto_save_delay = isset( $settings['auto_save_delay'] ) ? $settings['auto_save_delay'] : 1000;
        
        ?>
        <label>
            <input type="checkbox" name="wp_monaco_settings[auto_save]" value="1" <?php checked( $auto_save ); ?> />
            <?php esc_html_e( 'Enable auto-save', 'wp-monaco-editor' ); ?>
        </label>
        <br /><br />
        <label>
            <?php esc_html_e( 'Auto-save delay (ms):', 'wp-monaco-editor' ); ?>
            <input type="number" name="wp_monaco_settings[auto_save_delay]" value="<?php echo esc_attr( $auto_save_delay ); ?>" min="500" max="5000" step="100" />
        </label>
        <p class="description"><?php esc_html_e( 'Delay in milliseconds before auto-saving (500-5000)', 'wp-monaco-editor' ); ?></p>
        <?php
    }
}
