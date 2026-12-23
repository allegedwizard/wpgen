<?php
/**
 * A plugin with every kind of component, loaded against the WordPress
 * stand-in and driven through its hooks.
 */

require __DIR__ . '/fakewp.php';

$plugin = create_plugin();
foreach ( [
    [ '', 'create:component', [ 'Books', 'y' ] ],
    [ '/src/Books', 'component:post-type', [ 'book', 'Book', 'Books', 'books', 'y' ] ],
    [ '/src/Books', 'component:taxonomy', [ 'book-genre', 'Genre', 'Genres', 'book', 'y' ] ],
    [ '/src/Books', 'component:taxonomy-custom-fields', [ 'book-genre', 'Genre', 'y' ] ],
    [ '/src/Books', 'component:meta-box', [ 'Book Options', 'y' ] ],
    [ '/src/Books', 'component:user-meta', [] ],
    [ '/src/Books', 'component:user-list-table', [] ],
    [ '/src/Books', 'component:ajax-controller', [ 'Books', 'y' ] ],
    [ '/src/Books', 'component:rest-controller', [ 'Books', 'books', 'y' ] ],
    [ '/src/Books', 'component:http-api', [ 'Library', 'y' ] ],
    [ '', 'create:admin', [ 'Shop Settings', 'y', 'y' ] ],
    [ '', 'create:admin', [ 'More', 'n', 'Settings', 'y' ] ],
    [ '', 'create:email', [] ],
    [ '', 'create:block', [ 'Price Table', 'Prices', '', '', 'price', 'y' ] ],
    [ '', 'create:pattern', [ 'Shop Hero', 'A hero', 'featured', 'hero', '', 'y' ] ],
    [ '', 'create:elementor-module', [ 'Feature Cards', 'Cards', '', '', 'cards', 'y' ] ],
    [ '', 'create:bb-module', [ 'Photo Slider', 'Slides', 'Demo', 'Media', 'y' ] ],
    [ '', 'create:bb-settings-form', [ 'Slide', 'slide-form', 'y' ] ],
    [ '', 'create:gravity-forms', [ 'My CRM', 'y', 'y' ] ],
    [ '', 'create:theme-component', [] ],
] as [ $dir, $command, $answers ] ) {
    wpgen( $plugin . $dir, $command, $answers );
}

// ---- Without vendor/ it says so and does nothing else. Constants can be
// defined once, so this runs in a process of its own.
file_put_contents( WORK . '/no-vendor.php', '<?php
    const WORK = "x";
    require $argv[1] . "/tests/fakewp.php";
    require $argv[2];
    do_action( "admin_notices" );
    echo count( FakeWP::$hooks );' );
$output = shell_exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( WORK . '/no-vendor.php' ) . ' ' . escapeshellarg( REPO ) . ' ' . escapeshellarg( "$plugin/demo-shop.php" ) . ' 2>&1' );
same( 'without composer install the plugin only shows a notice', '<div class="notice notice-error"><p>Error: the composer autoloader does not exist for Demo Shop</p></div>1', $output );

// ---- Load. The deactivation code reports when it runs.
$file = "$plugin/src/Setup/DeactivatePlugin.php";
file_put_contents( $file, str_replace( '// Deactivate plugin...', "\$GLOBALS['deactivated'] = ( \$GLOBALS['deactivated'] ?? 0 ) + 1;", file_get_contents( $file ) ) );
$file = "$plugin/src/Setup/ActivatePlugin.php";
file_put_contents( $file, str_replace( '// Activate plugin...', "\$GLOBALS['activated'] = ( \$GLOBALS['activated'] ?? 0 ) + 1;", file_get_contents( $file ) ) );

load_plugin( $plugin );
do_action( 'gform_loaded' );
do_action( 'init' );
check( 'the plugin loads and init runs', true );
do_action( 'admin_menu' );
do_action( 'admin_init' );
do_action( 'rest_api_init' );
do_action( 'admin_enqueue_scripts' );
do_action( 'wp_enqueue_scripts' );
do_action( 'admin_notices' );
$printed = printed( fn() => do_action( 'admin_head' ) );
$got     = FakeWP::$registered;

// ---- Activation and deactivation
check( 'deactivation code does not run while the plugin loads', ! isset( $GLOBALS['deactivated'] ) );
do_action( 'deactivate' );
same( 'it runs once from the deactivation hook', 1, $GLOBALS['deactivated'] ?? 0 );
check( 'activation code does not run on a normal request', ! isset( $GLOBALS['activated'] ) );
do_action( 'activate' );
do_action( 'admin_init' );
do_action( 'admin_init' );
same( 'it runs once, on the first admin request after activation', 1, $GLOBALS['activated'] ?? 0 );

// ---- What was registered
same( 'admin and frontend assets load from the build folder', [
    'https://shop.test/wp-content/plugins/demo-shop/assets/build/demo-shop.admin.js',
    'https://shop.test/wp-content/plugins/demo-shop/assets/build/demo-shop.frontend.js',
], array_column( $got['wp_enqueue_script'], 1 ) );
same( 'the post type is registered', [ 'book', 'Books', 'books' ], [ $got['register_post_type'][0][0], $got['register_post_type'][0][1]['labels']['name'], $got['register_post_type'][0][1]['rewrite']['slug'] ] );
same( 'the taxonomy is registered for it', [ 'book-genre', [ 'book' ] ], array_slice( $got['register_taxonomy'][0], 0, 2 ) );
same( 'the top level page and the page under Settings', [ 'shop-settings', 'options-general.php' ], [ $got['add_menu_page'][0][3], $got['add_submenu_page'][0][0] ] );
same( 'the block folder', "$plugin/assets/blocks/price-table", str_replace( '\\', '/', $got['register_block_type'][0][0] ) );
same( 'the pattern, in the plugin category', [ 'demo-shop/shop-hero', [ 'demo-shop', 'featured' ] ], [ $got['register_block_pattern'][0][0], $got['register_block_pattern'][0][1]['categories'] ] );
check( 'and with its markup', str_contains( $got['register_block_pattern'][0][1]['content'], '<h2>Shop Hero</h2>' ) );
same( 'the Beaver Builder module', 'Photo Slider', $got['bb_module'][0][0]->params['name'] );
same( 'the Beaver Builder form', 'slide-form', $got['bb_form'][0][0] );
same( 'the Gravity Forms add-on', 'DemoShop\GravityForms\MyCrmFeedAddOn', $got['gf_addon'][0][0] );
same( 'the Gravity Forms settings tab', 'my_crm', $got['gf_settings'][0][0]['name'] );
same( 'the REST routes', [ [ 'demo-shop/v1', '/books' ], [ 'demo-shop/v1', '/books/(?P<id>\d+)' ] ], array_map( fn( $route ) => array_slice( $route, 0, 2 ), $got['register_rest_route'] ) );
check( 'the SVG thumbnail styles', str_contains( $printed, 'demo-shop-svg-admin' ) );

// ---- Elementor
$manager = new class {
    public $widgets = [];
    public $categories = [];
    public function register( $widget ) { $this->widgets[] = $widget; }
    public function add_category( $slug, $args ) { $this->categories[ $slug ] = $args; }
};
do_action( 'elementor/widgets/register', $manager );
do_action( 'elementor/elements/categories_registered', $manager );
$widget = $manager->widgets[0];
same( 'the Elementor widget and its category', [ 'demo-shop-feature-cards', 'eicon-code', [ 'demo-shop' ], [ 'cards' ], [ 'demo-shop' ] ], [ $widget->get_name(), $widget->get_icon(), $widget->get_categories(), $widget->get_keywords(), array_keys( $manager->categories ) ] );
same( 'its controls style it through {{WRAPPER}}', '{{WRAPPER}} .feature-cards__title', $widget->build()['title_typography']['selector'] );
$widget->settings = [ 'title' => '<b>Hi</b>' ];
check( 'it escapes its title', str_contains( printed( [ $widget, 'output' ] ), '&lt;b&gt;Hi' ) );
check( 'its editor preview prints', str_contains( printed( [ $widget, 'template' ] ), '{{{ settings.title }}}' ) );

// ---- Beaver Builder and block templates
$settings = (object) [ 'custom_field' => 'x', 'bg_color' => 'red' ];
$id       = 'abc123';
foreach ( [ 'frontend.php', 'frontend.css.php', 'frontend.js.php' ] as $file ) {
    $output = printed( function () use ( $plugin, $file, $settings, $id ) { include "$plugin/bb-modules/photo-slider/includes/$file"; } );
    check( "the Beaver Builder $file prints", str_contains( $output, 'frontend.php' === $file ? 'photo-slider' : 'abc123' ) );
}
$output = printed( function () use ( $plugin ) {
    $attributes = [ 'content' => 'Hello<script>x</script>' ];
    include "$plugin/assets/blocks/price-table/render.php";
} );
check( 'the block renders its content, filtered', str_contains( $output, '<p>Hello</p>' ), $output );
$args = apply_filters( 'register_block_type_args', [], 'demo-shop/price-table' );
same( 'the plugin keyword is added to its own blocks only', [ [ 'demo-shop' ], [] ], [ $args['keywords'], apply_filters( 'register_block_type_args', [], 'core/paragraph' ) ] );

// ---- Meta box
$post = new WP_Post( [ 'ID' => 5, 'post_title' => 'A book' ] );
do_action( 'add_meta_boxes_book', $post );
$box = FakeWP::$registered['add_meta_box'][0];
same( 'the meta box', [ 'book_options', 'Book Options' ], [ $box[0], $box[1] ] );
$output = printed( fn() => $box[2]( $post ) );
preg_match( '/name="book_options_nonce" value="(\w+)"/', $output, $nonce );
$_POST = [ '_some_option' => addslashes( 'C:\new "dir" <b>x</b>' ) ];
do_action( 'save_post_book', 5 );
same( 'a save without the nonce changes nothing', '', get_post_meta( 5, '_some_option', true ) );
$_POST['book_options_nonce'] = $nonce[1];
do_action( 'save_post_book', 5 );
same( 'a save keeps backslashes and quotes, and drops tags', 'C:\new "dir" x', get_post_meta( 5, '_some_option', true ) );
eval( 'namespace DemoShop\Books; class JsonMetaBox extends \DemoShop\Abstract\AbstractMetaBox { const ID = "book_options"; const POST_TYPES = ["json"]; protected $json_keys = ["_rows"]; }' );
new DemoShop\Books\JsonMetaBox;
$rows           = [ [ 'path' => 'C:\new', 'say' => 'a "quote" and O\'Brien' ] ];
$_POST['_rows'] = addslashes( json_encode( $rows ) );
do_action( 'save_post_json', 5 );
same( 'JSON values come back exactly as entered', $rows, get_post_meta( 5, '_rows', true ) );

// ---- Term and user fields
$_POST = [ '_order' => addslashes( '<script>alert(1)</script>3\4' ) ];
do_action( 'edited_book-genre', 9, 9 );
same( 'a term field is sanitized when saved', 'alert(1)3\4', get_term_meta( 9, '_order', true ) );
FakeWP::$meta['term'][9]['_order'] = '"><img src=x>';
check( 'and escaped in the list table', ! str_contains( apply_filters( 'manage_book-genre_custom_column', '', '_order', 9 ), '<img' ) );
check( 'and in its form', ! str_contains( printed( fn() => do_action( 'book-genre_edit_form_fields', new WP_Term( 9 ), 'book-genre' ) ), '<img' ) );
check( 'the add form has the field', str_contains( printed( fn() => do_action( 'book-genre_add_form_fields', 'book-genre' ) ), 'name="_order"' ) );
$_POST = $_REQUEST = [ '_attached_users' => '[3,4]' ];
do_action( 'edit_user_profile_update', 7 );
same( 'the example user field is saved', [ 3, 4 ], get_user_meta( 7, '_attached_users', true ) );
check( 'and shown again', str_contains( printed( fn() => do_action( 'show_user_profile', new WP_User( 7 ) ) ), 'value="[3,4]"' ) );
$_POST = $_REQUEST = [];

// ---- List tables
same( 'a column of another plugin is left alone', '', printed( fn() => do_action( 'manage_book_posts_custom_column', 'wpseo-score', 5 ) ) );
$columns = apply_filters( 'manage_users_columns', [ 'username' => 'Name' ] );
check( 'the user columns are added', isset( $columns['username'], $columns['_example_meta'], $columns['_example_count'] ) );
FakeWP::$meta['user'][7]['_example_meta'] = '<i>x';
same( 'and filled, escaped', '&lt;i&gt;x', apply_filters( 'manage_users_custom_column', '', '_example_meta', 7 ) );
same( 'a user column of another plugin is left alone', 'theirs', apply_filters( 'manage_users_custom_column', 'theirs', 'other', 7 ) );
$_GET  = [ '_example_filter' => 'one' ];
$query = new WP_User_Query( [ 'orderby' => 'example_meta' ] );
do_action( 'pre_get_users', $query );
check( 'the user list sorts and filters', '_example_meta' === $query->get( 'meta_key' ) && in_array( [ 'key' => '_example_meta', 'value' => 'one' ], $query->get( 'meta_query' ), true ), $query->query );
check( 'the filter shows once, at the top', 1 === substr_count( printed( function () { do_action( 'restrict_manage_users', 'top' ); do_action( 'restrict_manage_users', 'bottom' ); } ), '<select' ) );
$_GET  = [];
$table = new DemoShop\Books\BookPostTypeListTableFilter;
check( 'the optional post filter works without a choice made', str_contains( printed( fn() => $table->custom_filters( 'book' ) ), '<option value="" selected' ) );
$table->process_filters( new WP_Query( [] ) );
check( 'and ignores a query without a post type', true );

// ---- Post type model
FakeWP::$posts = [ $post ];
same( 'the model lists posts', [ $post ], DemoShop\Books\Books::all() );
same( 'and as select options', [ '' => 'Select...', 5 => 'A book' ], DemoShop\Books\Books::all_as_select_options() );

// ---- AJAX and REST
$answer = function ( $callback ) {
    try {
        $callback();
    } catch ( FakeExit $exit ) {
        return $exit->getMessage();
    }
    return 'no answer';
};
same( 'an AJAX call without a nonce is refused', 'error 401 "Invalid nonce token."', $answer( fn() => do_action( 'wp_ajax_demo_shop_example_action' ) ) );
$_REQUEST['nonce'] = wp_create_nonce( 'demo_shop_example_action' );
same( 'and with one it answers', 'success []', $answer( fn() => do_action( 'wp_ajax_demo_shop_example_action' ) ) );
$show = $got['register_rest_route'][1][2]['callback'];
same( 'a REST item', [ 'id' => 5 ], $show( new WP_REST_Request( [ 'id' => 5 ] ) )->data );
same( 'a missing REST item is a 404', 404, $show( new WP_REST_Request )->data['status'] );
$controller = $got['register_rest_route'][0][2]['callback'][0];
$call       = fn( $method, ...$args ) => ( fn() => $this->$method( ...$args ) )->call( $controller );
$allowed    = $call( 'require_capability', 'edit_posts' );
same( 'a REST route can require a capability', 403, $allowed()->data['status'] );
FakeWP::$user_id = 0;
same( 'and a login', [ 401, 401 ], [ $allowed()->data['status'], $call( 'require_login' )()->data['status'] ] );
FakeWP::$user_id = 7;
$allowed = $call( 'require_capability', 'manage_options' );
same( 'and lets the right user in', true, $allowed() );
same( 'a list carries the page count', [ 'X-WP-Total' => 21, 'X-WP-TotalPages' => 3 ], $call( 'paginated', [], 21, 10 )->headers );

// ---- HTTP client
$api = new DemoShop\Books\LibraryApi;
same( 'the HTTP client decodes the answer', [ 'ok' => true ], $api->get_something( [ 'a' => 'b c' ] ) );
same( 'and builds the address', 'https://example.com/api/something?a=b+c', FakeWP::$http[0][1] );
same( 'and posts', [ 'x' => 1 ], $api->post_something( [ 'x' => 1 ] ) ? FakeWP::$http[1][2]['body'] : null );

// ---- Email, without Emogrifier
$sent = ( new DemoShop\Emails\ExampleEmail( 'a@example.com', [ 'display_name' => '<b>Ann', 'cta_url' => 'javascript:alert(1)' ] ) )->send();
check( 'the example email is sent', $sent && 'a@example.com' === FakeWP::$mail[0][0] && 'From: Test <Shop> <noreply@shop.test>' === FakeWP::$mail[0][3][1], FakeWP::$mail );
check( 'inside the layout, escaped', str_contains( FakeWP::$mail[0][2], '<!DOCTYPE html>' ) && str_contains( FakeWP::$mail[0][2], 'Hi &lt;b&gt;Ann' ) && ! str_contains( FakeWP::$mail[0][2], 'href="javascript:' ) );

// ---- Gravity Forms
$addon = DemoShop\GravityForms\MyCrmFeedAddOn::get_instance();
$addon->process_feed( [ 'meta' => [ 'feedName' => 'F' ] ], [ 'id' => 1, '1' => 'a@example.com' ], [] );
same( 'a feed writes an entry note', [ 1, 'Feed "F" processed.', 'success' ], [ $addon->notes[0][0], html_entity_decode( $addon->notes[0][1] ), $addon->notes[0][2] ] );
check( 'the feed has its settings', 3 === count( $addon->feed_settings_fields() ) );
$note = fn( $type ) => apply_filters( 'gform_notes_avatar', 'avatar', (object) [ 'note_type' => $type ] );
check( 'only its own notes get the icon', 'avatar' === $note( 'user' ) && 'avatar' !== $note( 'my_crm' ) );
$page   = FakeWP::$registered['gf_settings'][0][0]['handler'];
$output = printed( $page );
preg_match( '/name="_my_crm_nonce" value="(\w+)"/', $output, $nonce );
$_POST        = [ 'api_url' => 'https://api.test/', 'api_key' => 'k3y"', '_my_crm_nonce' => 'wrong' ];
do_action( 'admin_init' );
same( 'connection settings need the nonce', false, get_option( 'demo_shop_gf_settings' ) );
$_POST['_my_crm_nonce'] = $nonce[1];
FakeWP::$caps = [];
do_action( 'admin_init' );
same( 'and the capability', false, get_option( 'demo_shop_gf_settings' ) );
FakeWP::$caps = [ 'manage_options' ];
do_action( 'admin_init' );
$_POST  = [];
$stored = DemoShop\GravityForms\MyCrmSettings::get();
same( 'then they are saved', [ 'https://api.test', 'k3y"', true ], [ $stored->api_url(), $stored->api_key(), $stored->is_configured() ] );
check( 'and shown escaped', str_contains( printed( $page ), 'value="k3y&quot;"' ) );
define( 'DEMO_SHOP_API_KEY', 'from-config' );
check( 'a constant wins over the saved key, which is not shown', 'from-config' === $stored->api_key() && ! str_contains( printed( $page ), 'k3y' ) );

// ---- Settings page
$page  = $got['add_menu_page'][0][4];
$tab   = $page[0]->tabs[0];
$_GET  = [ 'page' => 'shop-settings' ];
$_POST = [ 'example_option' => addslashes( "O'Brien <i>" ), 'main_nonce' => 'wrong' ];
do_action( 'admin_init' );
same( 'settings need the nonce', '', DemoShop\Admin\Settings::get()->example_option() );
check( 'and the page says so', str_contains( printed( $page ), 'Nonce error' ) );
preg_match( '/name="main_nonce" value="(\w+)"/', printed( $page ), $nonce );
$_POST['main_nonce'] = $nonce[1];
do_action( 'admin_init' );
same( 'then they are saved', "O'Brien", DemoShop\Admin\Settings::get()->example_option() );
check( 'and the page says that', str_contains( printed( $page ), 'Settings saved!' ) );
same( 'the submenu lists the tabs', 'admin.php?page=shop-settings&tab=main', $GLOBALS['submenu']['shop-settings'][0][2] );

// ---- Theme helper
file_put_contents( "$plugin/assets/templates/card.php", '<p><?php echo $args["name"]; ?></p>' );
same( 'a plugin template is found', '<p>Ann</p>', DemoShop\Theme\Theme::get_template_part( 'card', [ 'name' => 'Ann' ] ) );
check( 'a missing one is reported to administrators', str_contains( DemoShop\Theme\Theme::get_template_part( 'nope' ), 'unable to resolve template path: nope' ) );
FakeWP::$caps = [];
same( 'and to nobody else', '', DemoShop\Theme\Theme::get_template_part( 'nope' ) );
