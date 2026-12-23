<?php
/**
 * A small stand-in for WordPress, enough to load a generated plugin and drive
 * it from the command line. Not WordPress: only what the stubs call is here,
 * and it behaves like the real thing in the ways the tests rely on (hook
 * order, meta that is unslashed when saved, escaping).
 *
 * Functions that end the request (JSON answers) throw a FakeExit instead.
 */

define( 'ABSPATH', WORK . '/' );

class FakeExit extends Exception {}

class FakeWP
{
    public static $hooks      = [];
    public static $options    = [];
    public static $meta       = [];   // "post", "term", "user" => id => key => value
    public static $registered = [];   // What the plugin registered: kind => list of arguments.
    public static $caps       = [ 'manage_options', 'upload_files', 'activate_plugins' ];
    public static $user_id    = 7;
    public static $mail       = [];
    public static $http       = [];
    public static $http_code  = 200;
    public static $posts      = [];

    public static function record( $kind, ...$args ) {
        self::$registered[ $kind ][] = $args;
    }
}

// ---- Hooks
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
    if ( ! is_callable( $callback ) ) {
        throw new TypeError( "The callback for $hook cannot be called." );
    }
    FakeWP::$hooks[ $hook ][ $priority ][] = [ $callback, $args ];
    return true;
}
function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
    return add_filter( $hook, $callback, $priority, $args );
}
function apply_filters( $hook, $value, ...$args ) {
    $callbacks = FakeWP::$hooks[ $hook ] ?? [];
    ksort( $callbacks );
    foreach ( $callbacks as $at_priority ) {
        foreach ( $at_priority as [ $callback, $count ] ) {
            $value = $callback( ...array_slice( [ $value, ...$args ], 0, $count ) );
        }
    }
    return $value;
}
function do_action( $hook, ...$args ) {
    $callbacks = FakeWP::$hooks[ $hook ] ?? [];
    ksort( $callbacks );
    foreach ( $callbacks as $at_priority ) {
        foreach ( $at_priority as [ $callback, $count ] ) {
            $callback( ...array_slice( $args, 0, $count ) );
        }
    }
}
/** What a hook prints. */
function printed( $callback ) {
    ob_start();
    try {
        $callback();
    } finally {
        $output = ob_get_clean();
    }
    return $output;
}
function register_activation_hook( $file, $callback ) { FakeWP::$hooks['activate'][10][] = [ $callback, 0 ]; }
function register_deactivation_hook( $file, $callback ) { FakeWP::$hooks['deactivate'][10][] = [ $callback, 0 ]; }

// ---- Options and meta. WordPress unslashes meta, and not options.
function get_option( $key, $default = false ) { return FakeWP::$options[ $key ] ?? $default; }
function update_option( $key, $value ) { FakeWP::$options[ $key ] = $value; return true; }
function delete_option( $key ) { unset( FakeWP::$options[ $key ] ); return true; }
function wp_unslash( $value ) { return is_array( $value ) ? array_map( 'wp_unslash', $value ) : ( is_string( $value ) ? stripslashes( $value ) : $value ); }
function wp_slash( $value ) { return is_array( $value ) ? array_map( 'wp_slash', $value ) : ( is_string( $value ) ? addslashes( $value ) : $value ); }
foreach ( [ 'post', 'term', 'user' ] as $type ) {
    eval( "function update_{$type}_meta( \$id, \$key, \$value ) { FakeWP::\$meta['$type'][ \$id ][ \$key ] = wp_unslash( \$value ); return true; }
           function get_{$type}_meta( \$id, \$key, \$single = false ) { return FakeWP::\$meta['$type'][ \$id ][ \$key ] ?? ''; }" );
}

// ---- Text
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $url ) { return esc_html( preg_replace( '/^javascript:/i', '', $url ) ); }
function esc_url_raw( $url ) { return preg_replace( '/^javascript:/i', '', $url ); }
function __( $text, $domain = '' ) { return $text; }
function _x( $text, $context, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html( $text ); }
function sanitize_text_field( $text ) { return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $text ) ) ); }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
function wp_kses_post( $text ) { return preg_replace( '#<script.*?</script>#is', '', $text ); }
function absint( $value ) { return abs( (int) $value ); }
function trailingslashit( $path ) { return untrailingslashit( $path ) . '/'; }
function untrailingslashit( $path ) { return rtrim( $path, '/\\' ); }
function wp_parse_args( $args, $defaults = [] ) { return array_merge( $defaults, is_array( $args ) ? $args : [] ); }
function wp_parse_url( $url, $part = -1 ) { return parse_url( $url, $part ); }
function selected( $a, $b ) { echo (string) $a === (string) $b ? " selected='selected'" : ''; }

// ---- The site and the visitor
function plugin_dir_url( $file ) { return 'https://shop.test/wp-content/plugins/' . basename( dirname( $file ) ) . '/'; }
function home_url( $path = '' ) { return 'https://shop.test' . $path; }
function admin_url( $path = '' ) { return 'https://shop.test/wp-admin/' . $path; }
function get_bloginfo( $what ) { return 'Test <Shop>'; }
function is_admin() { return true; }
function is_user_logged_in() { return FakeWP::$user_id > 0; }
function current_user_can( $cap ) { return in_array( $cap, FakeWP::$caps, true ); }
function get_current_user_id() { return FakeWP::$user_id; }
function wp_create_nonce( $action ) { return md5( $action . FakeWP::$user_id ); }
function wp_verify_nonce( $nonce, $action ) { return hash_equals( wp_create_nonce( $action ), (string) $nonce ); }
function wp_nonce_field( $action, $name ) { printf( '<input type="hidden" name="%s" value="%s">', $name, wp_create_nonce( $action ) ); }
function wp_send_json_error( $data = null, $status = 400 ) { throw new FakeExit( "error $status " . json_encode( $data ) ); }
function wp_send_json_success( $data = null ) { throw new FakeExit( 'success ' . json_encode( $data ) ); }
function wp_mail( ...$args ) { FakeWP::$mail[] = $args; return true; }
function submit_button( $text, $type = '', $name = 'submit', $wrap = true ) { printf( '<input type="submit" name="%s" value="%s">', $name, esc_attr( $text ) ); }

// ---- What a plugin registers
foreach ( [ 'wp_enqueue_style', 'wp_enqueue_script', 'wp_register_style', 'wp_register_script', 'register_post_type', 'register_taxonomy', 'register_rest_route', 'add_meta_box', 'add_menu_page', 'add_submenu_page', 'register_block_type', 'register_block_pattern', 'register_block_pattern_category' ] as $function ) {
    eval( "function $function( ...\$args ) { FakeWP::record( '$function', ...\$args ); }" );
}
function get_block_wrapper_attributes() { return 'class="wp-block"'; }
function get_file_data( $file, $headers ) {
    $contents = file_get_contents( $file );
    return array_map( fn( $label ) => preg_match( '/^[ \t\/*#@]*' . preg_quote( $label, '/' ) . ':(.*)$/mi', $contents, $match ) ? trim( $match[1] ) : '', $headers );
}
function get_template_part( $slug, $name = null, $args = [] ) {}

// ---- Uploads
function wp_check_filetype( $filename, $mimes = null ) {
    foreach ( $mimes ?? [ 'png' => 'image/png' ] as $ext => $type ) {
        if ( preg_match( "!\.($ext)$!i", $filename, $match ) ) {
            return [ 'ext' => $match[1], 'type' => $type ];
        }
    }
    return [ 'ext' => false, 'type' => false ];
}
function get_post_mime_type( $post ) { return $post->post_mime_type; }
function get_attached_file( $id ) { return FakeWP::$posts[ $id ]; }

// ---- HTTP: nothing leaves the machine.
function wp_remote_get( $url, $args = [] ) { FakeWP::$http[] = [ 'GET', $url, $args ]; return [ 'response' => [ 'code' => FakeWP::$http_code, 'message' => 'Teapot' ], 'body' => '{"ok":true}' ]; }
function wp_remote_post( $url, $args = [] ) { FakeWP::$http[] = [ 'POST', $url, $args ]; return [ 'response' => [ 'code' => FakeWP::$http_code, 'message' => 'Teapot' ], 'body' => '{"ok":true}' ]; }
function is_wp_error( $thing ) { return $thing instanceof WP_Error; }

class WP_Error
{
    public function __construct( public $code = '', public $message = '', public $data = '' ) {}
}
class WP_Post
{
    public $ID;
    public $post_title = '';
    public $post_mime_type = '';
    public function __construct( array $fields ) { foreach ( $fields as $key => $value ) { $this->$key = $value; } }
}
class WP_Term
{
    public function __construct( public $term_id ) {}
}
class WP_User
{
    public function __construct( public $ID ) {}
}
class WP_Query
{
    public $posts;
    public $query;
    public function __construct( $args = [] ) { $this->query = $args; $this->posts = FakeWP::$posts; }
    public function get( $key ) { return $this->query[ $key ] ?? ''; }
    public function set( $key, $value ) { $this->query[ $key ] = $value; }
}
class WP_User_Query extends WP_Query {}
class WP_REST_Server
{
    const READABLE = 'GET';
}
class WP_REST_Request
{
    public function __construct( private $params = [] ) {}
    public function get_param( $key ) { return $this->params[ $key ] ?? null; }
}
class WP_REST_Response
{
    public $headers = [];
    public function __construct( public $data = null, public $status = 200 ) {}
    public function header( $name, $value ) { $this->headers[ $name ] = $value; }
}

require __DIR__ . '/fake-plugins.php';

/** Load a generated plugin the way WordPress does. */
function load_plugin( $dir ) {
    $config = json_decode( file_get_contents( "$dir/wpgen.config.json" ), true );
    is_dir( "$dir/vendor" ) || mkdir( "$dir/vendor" );
    file_put_contents( "$dir/vendor/autoload.php", '<?php spl_autoload_register( function ( $class ) {
        $prefix = ' . var_export( $config['plugin_namespace'] . '\\', true ) . ';
        if ( str_starts_with( $class, $prefix ) ) {
            require dirname( __DIR__ ) . "/src/" . str_replace( "\\\\", "/", substr( $class, strlen( $prefix ) ) ) . ".php";
        }
    } );' );
    require $dir . '/' . basename( $dir ) . '.php';
}
