<?php
/**
 * Filesystem API for Monaco Editor
 *
 * Provides REST API endpoints for filesystem operations with security checks
 *
 * @package WP_Monaco_Editor
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Filesystem API class
 */
class WP_Monaco_Filesystem_API {
    
    /**
     * Single instance
     *
     * @var WP_Monaco_Filesystem_API
     */
    private static $instance = null;
    
    /**
     * REST API namespace
     *
     * @var string
     */
    private $namespace = 'wp-monaco/v1';
    
    /**
     * Get instance
     *
     * @return WP_Monaco_Filesystem_API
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
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }
    
    /**
     * Register REST API routes
     */
    public function register_routes() {
        // List directory contents
        register_rest_route( $this->namespace, '/fs/list', array(
            'methods' => 'GET',
            'callback' => array( $this, 'list_directory' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );
        
        // Read file
        register_rest_route( $this->namespace, '/fs/read', array(
            'methods' => 'GET',
            'callback' => array( $this, 'read_file' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );
        
        // Write file
        register_rest_route( $this->namespace, '/fs/write', array(
            'methods' => 'POST',
            'callback' => array( $this, 'write_file' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );
        
        // Delete file/folder
        register_rest_route( $this->namespace, '/fs/delete', array(
            'methods' => 'POST',
            'callback' => array( $this, 'delete_path' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );
        
        // Create directory
        register_rest_route( $this->namespace, '/fs/mkdir', array(
            'methods' => 'POST',
            'callback' => array( $this, 'create_directory' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );
        
        // Rename file/folder
        register_rest_route( $this->namespace, '/fs/rename', array(
            'methods' => 'POST',
            'callback' => array( $this, 'rename_path' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );
        
        // Get file stats
        register_rest_route( $this->namespace, '/fs/stat', array(
            'methods' => 'GET',
            'callback' => array( $this, 'get_stat' ),
            'permission_callback' => array( $this, 'check_permission' ),
        ) );
    }
    
    /**
     * Check user permission
     *
     * @param WP_REST_Request $request Request object
     * @return bool
     */
    public function check_permission( $request ) {
        $settings = get_option( 'wp_monaco_settings', array() );
        $required_capability = isset( $settings['allowed_capability'] ) ? $settings['allowed_capability'] : 'manage_options';
        
        return current_user_can( $required_capability );
    }
    
    /**
     * Validate and resolve path
     *
     * @param string $path Relative path
     * @return string|WP_Error Absolute path or error
     */
    private function validate_path( $path ) {
        // Remove leading slash
        $path = ltrim( $path, '/' );
        
        // Get absolute path
        $full_path = ABSPATH . $path;
        $real_path = realpath( $full_path );
        
        // If path doesn't exist yet (for new files), validate parent directory
        if ( false === $real_path ) {
            $parent_dir = dirname( $full_path );
            $real_path = realpath( $parent_dir );
            if ( false !== $real_path ) {
                $real_path = $real_path . DIRECTORY_SEPARATOR . basename( $full_path );
            }
        }
        
        // Check if path is within WordPress directory
        if ( false === $real_path || strpos( $real_path, ABSPATH ) !== 0 ) {
            return new WP_Error( 'invalid_path', __( 'Path is outside WordPress directory', 'wp-monaco-editor' ), array( 'status' => 403 ) );
        }
        
        // Check folder whitelist
        $settings = get_option( 'wp_monaco_settings', array() );
        $allowed_folders = isset( $settings['allowed_folders'] ) ? $settings['allowed_folders'] : array();
        
        if ( empty( $allowed_folders ) ) {
            return new WP_Error( 'no_folders_allowed', __( 'No folders are configured for access', 'wp-monaco-editor' ), array( 'status' => 403 ) );
        }
        
        // Check if path is within allowed folders
        $is_allowed = false;
        foreach ( $allowed_folders as $folder ) {
            $allowed_path = ABSPATH . ltrim( $folder, '/' );
            $real_allowed_path = realpath( $allowed_path );
            
            if ( false !== $real_allowed_path && strpos( $real_path, $real_allowed_path ) === 0 ) {
                $is_allowed = true;
                break;
            }
        }
        
        if ( ! $is_allowed ) {
            return new WP_Error( 'folder_not_allowed', __( 'Access to this folder is not allowed', 'wp-monaco-editor' ), array( 'status' => 403 ) );
        }
        
        return $real_path;
    }
    
    /**
     * Check if operation is allowed
     *
     * @param string $operation Operation name
     * @return bool
     */
    private function is_operation_allowed( $operation ) {
        $settings = get_option( 'wp_monaco_settings', array() );
        $allowed_operations = isset( $settings['allowed_operations'] ) ? $settings['allowed_operations'] : array();
        
        return isset( $allowed_operations[ $operation ] ) && $allowed_operations[ $operation ];
    }
    
    /**
     * List directory contents
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response|WP_Error
     */
    public function list_directory( $request ) {
        $path = $request->get_param( 'path' );
        $path = $path ? $path : '.';
        
        $full_path = $this->validate_path( $path );
        if ( is_wp_error( $full_path ) ) {
            return $full_path;
        }
        
        if ( ! is_dir( $full_path ) ) {
            return new WP_Error( 'not_directory', __( 'Path is not a directory', 'wp-monaco-editor' ), array( 'status' => 400 ) );
        }
        
        $items = array();
        $files = scandir( $full_path );
        
        foreach ( $files as $file ) {
            if ( $file === '.' || $file === '..' ) {
                continue;
            }
            
            $file_path = $full_path . DIRECTORY_SEPARATOR . $file;
            $is_dir = is_dir( $file_path );
            
            $items[] = array(
                'name' => $file,
                'is_dir' => $is_dir,
                'size' => $is_dir ? 0 : filesize( $file_path ),
                'mtime' => filemtime( $file_path ),
            );
        }
        
        return rest_ensure_response( $items );
    }
    
    /**
     * Read file contents
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response|WP_Error
     */
    public function read_file( $request ) {
        if ( ! $this->is_operation_allowed( 'read' ) ) {
            return new WP_Error( 'operation_not_allowed', __( 'Read operation is not allowed', 'wp-monaco-editor' ), array( 'status' => 403 ) );
        }
        
        $path = $request->get_param( 'path' );
        $full_path = $this->validate_path( $path );
        
        if ( is_wp_error( $full_path ) ) {
            return $full_path;
        }
        
        if ( ! is_file( $full_path ) ) {
            return new WP_Error( 'not_file', __( 'Path is not a file', 'wp-monaco-editor' ), array( 'status' => 400 ) );
        }
        
        $content = file_get_contents( $full_path );
        
        return rest_ensure_response( array(
            'content' => base64_encode( $content ),
            'size' => strlen( $content ),
            'encoding' => 'base64',
        ) );
    }
    
    /**
     * Write file contents
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response|WP_Error
     */
    public function write_file( $request ) {
        if ( ! $this->is_operation_allowed( 'write' ) ) {
            return new WP_Error( 'operation_not_allowed', __( 'Write operation is not allowed', 'wp-monaco-editor' ), array( 'status' => 403 ) );
        }
        
        $path = $request->get_param( 'path' );
        $content = $request->get_param( 'content' );
        $encoding = $request->get_param( 'encoding' );
        
        $full_path = $this->validate_path( $path );
        
        if ( is_wp_error( $full_path ) ) {
            return $full_path;
        }
        
        // Decode content if base64
        if ( $encoding === 'base64' ) {
            $content = base64_decode( $content );
        }
        
        // Create directory if it doesn't exist
        $dir = dirname( $full_path );
        if ( ! is_dir( $dir ) ) {
            wp_mkdir_p( $dir );
        }
        
        // Write file
        $result = file_put_contents( $full_path, $content );
        
        if ( false === $result ) {
            return new WP_Error( 'write_failed', __( 'Failed to write file', 'wp-monaco-editor' ), array( 'status' => 500 ) );
        }
        
        return rest_ensure_response( array(
            'success' => true,
            'bytes_written' => $result,
        ) );
    }
    
    /**
     * Delete file or directory
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response|WP_Error
     */
    public function delete_path( $request ) {
        if ( ! $this->is_operation_allowed( 'delete' ) ) {
            return new WP_Error( 'operation_not_allowed', __( 'Delete operation is not allowed', 'wp-monaco-editor' ), array( 'status' => 403 ) );
        }
        
        $path = $request->get_param( 'path' );
        $full_path = $this->validate_path( $path );
        
        if ( is_wp_error( $full_path ) ) {
            return $full_path;
        }
        
        if ( ! file_exists( $full_path ) ) {
            return new WP_Error( 'not_found', __( 'Path does not exist', 'wp-monaco-editor' ), array( 'status' => 404 ) );
        }
        
        if ( is_dir( $full_path ) ) {
            $result = $this->delete_directory_recursive( $full_path );
        } else {
            $result = unlink( $full_path );
        }
        
        if ( ! $result ) {
            return new WP_Error( 'delete_failed', __( 'Failed to delete path', 'wp-monaco-editor' ), array( 'status' => 500 ) );
        }
        
        return rest_ensure_response( array( 'success' => true ) );
    }
    
    /**
     * Delete directory recursively
     *
     * @param string $dir Directory path
     * @return bool
     */
    private function delete_directory_recursive( $dir ) {
        $files = array_diff( scandir( $dir ), array( '.', '..' ) );
        
        foreach ( $files as $file ) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            
            if ( is_dir( $path ) ) {
                $this->delete_directory_recursive( $path );
            } else {
                unlink( $path );
            }
        }
        
        return rmdir( $dir );
    }
    
    /**
     * Create directory
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response|WP_Error
     */
    public function create_directory( $request ) {
        if ( ! $this->is_operation_allowed( 'mkdir' ) ) {
            return new WP_Error( 'operation_not_allowed', __( 'Create directory operation is not allowed', 'wp-monaco-editor' ), array( 'status' => 403 ) );
        }
        
        $path = $request->get_param( 'path' );
        $full_path = $this->validate_path( $path );
        
        if ( is_wp_error( $full_path ) ) {
            return $full_path;
        }
        
        if ( file_exists( $full_path ) ) {
            return new WP_Error( 'already_exists', __( 'Path already exists', 'wp-monaco-editor' ), array( 'status' => 400 ) );
        }
        
        $result = wp_mkdir_p( $full_path );
        
        if ( ! $result ) {
            return new WP_Error( 'mkdir_failed', __( 'Failed to create directory', 'wp-monaco-editor' ), array( 'status' => 500 ) );
        }
        
        return rest_ensure_response( array( 'success' => true ) );
    }
    
    /**
     * Rename file or directory
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response|WP_Error
     */
    public function rename_path( $request ) {
        if ( ! $this->is_operation_allowed( 'rename' ) ) {
            return new WP_Error( 'operation_not_allowed', __( 'Rename operation is not allowed', 'wp-monaco-editor' ), array( 'status' => 403 ) );
        }
        
        $from = $request->get_param( 'from' );
        $to = $request->get_param( 'to' );
        
        $full_from = $this->validate_path( $from );
        $full_to = $this->validate_path( $to );
        
        if ( is_wp_error( $full_from ) ) {
            return $full_from;
        }
        
        if ( is_wp_error( $full_to ) ) {
            return $full_to;
        }
        
        if ( ! file_exists( $full_from ) ) {
            return new WP_Error( 'not_found', __( 'Source path does not exist', 'wp-monaco-editor' ), array( 'status' => 404 ) );
        }
        
        if ( file_exists( $full_to ) ) {
            return new WP_Error( 'already_exists', __( 'Destination path already exists', 'wp-monaco-editor' ), array( 'status' => 400 ) );
        }
        
        $result = rename( $full_from, $full_to );
        
        if ( ! $result ) {
            return new WP_Error( 'rename_failed', __( 'Failed to rename path', 'wp-monaco-editor' ), array( 'status' => 500 ) );
        }
        
        return rest_ensure_response( array( 'success' => true ) );
    }
    
    /**
     * Get file/directory stats
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response|WP_Error
     */
    public function get_stat( $request ) {
        $path = $request->get_param( 'path' );
        $full_path = $this->validate_path( $path );
        
        if ( is_wp_error( $full_path ) ) {
            return $full_path;
        }
        
        if ( ! file_exists( $full_path ) ) {
            return new WP_Error( 'not_found', __( 'Path does not exist', 'wp-monaco-editor' ), array( 'status' => 404 ) );
        }
        
        return rest_ensure_response( array(
            'is_dir' => is_dir( $full_path ),
            'size' => is_file( $full_path ) ? filesize( $full_path ) : 0,
            'mtime' => filemtime( $full_path ),
        ) );
    }
}
