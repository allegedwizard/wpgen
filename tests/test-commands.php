<?php
/**
 * Every command, run as a person would run it: what it writes, that the
 * result is complete, and that running it again loses nothing.
 */

// ---- config: saves the answers, keeps skipped ones out.
$result = wpgen( PLUGINS, 'config', [ '', '', 'https://example.com/p', 'Ann "The" Author', 'https://example.com', 'annvendor', 'Ann', 'ann@example.com', 'y' ] );
same( 'config saves the answers and leaves out the skipped ones', [
    'plugin_url'            => 'https://example.com/p',
    'plugin_author'         => 'Ann The Author',
    'plugin_author_url'     => 'https://example.com',
    'composer_vendor_name'  => 'annvendor',
    'composer_author_name'  => 'Ann',
    'composer_author_email' => 'ann@example.com',
], json_decode( file_get_contents( WORK . '/wpgen/defaults.json' ), true ) );

// ---- create:plugin
$plugin = create_plugin();
same( 'create:plugin names the directory after the plugin', PLUGINS . '/demo-shop', $plugin );
$files = array_keys( read_tree( $plugin ) );
sort( $files );
same( 'create:plugin writes the whole scaffold', [
    '.gitignore',
    'assets/js/src/admin/index.js',
    'assets/js/src/frontend/index.js',
    'assets/sass/_variables.scss',
    'assets/sass/admin.scss',
    'assets/sass/frontend.scss',
    'assets/scripts/build-zip.js',
    'composer-ran.txt',
    'composer.json',
    'demo-shop.php',
    'package.json',
    'src/DemoShop.php',
    'src/Setup/ActivatePlugin.php',
    'src/Setup/DeactivatePlugin.php',
    'src/Setup/EnqueueAssets.php',
    'src/Setup/SetupComponent.php',
    'src/Setup/SvgSupport.php',
    'webpack.config.js',
    'wpgen.config.json',
], $files );
check( 'create:plugin runs composer install in the new plugin', 'install' === trim( file_get_contents( "$plugin/composer-ran.txt" ) ) );
same( 'create:plugin works out the identifiers', [
    'plugin_name'             => 'Demo Shop',
    'plugin_description'      => 'A demo.',
    'plugin_url'              => 'https://example.com/plugin',
    'plugin_author'           => 'Test Author',
    'plugin_author_url'       => 'https://example.com',
    'plugin_text_domain'      => 'demo-shop',
    'plugin_namespace'        => 'DemoShop',
    'plugin_constants_prefix' => 'DEMO_SHOP_',
    'plugin_main_class'       => 'DemoShop',
    'plugin_filter_prefix'    => 'demo_shop_',
    'composer_vendor_name'    => 'testvendor',
    'composer_package_name'   => 'testvendor/demo-shop',
    'composer_author_name'    => 'Tess Tester',
    'composer_author_email'   => 'tess@example.com',
], json_decode( file_get_contents( "$plugin/wpgen.config.json" ), true ) );
$composer = json_decode( file_get_contents( "$plugin/composer.json" ), true );
same( 'composer.json autoloads the namespace', [ 'DemoShop\\' => 'src/' ], $composer['autoload']['psr-4'] );

// ---- Every other command. Each: directory, answers, the files it adds.
$component = "$plugin/src/Books";
$commands  = [
    'create:component' => [ $plugin, [ 'Books', 'y' ], [ 'src/Books/BooksComponent.php' ] ],
    'component:post-type' => [ $component, [ 'book', 'Book', 'Books', 'books', 'y' ], [
        'src/Abstract/AbstractPostType.php', 'src/Abstract/AbstractPostTypeModel.php', 'src/Abstract/AbstractPostTypeListTable.php',
        'src/Books/BookPostType.php', 'src/Books/Books.php', 'src/Books/BookPostTypeListTableFilter.php',
    ] ],
    'component:post-type-list-table' => [ $component, [ 'y' ], [] ],
    'component:taxonomy' => [ $component, [ 'book-genre', 'Genre', 'Genres', 'book', 'y' ], [ 'src/Abstract/AbstractTaxonomy.php', 'src/Books/GenreTaxonomy.php' ] ],
    'component:taxonomy-custom-fields' => [ $component, [ 'book-genre', 'Genre', 'y' ], [ 'src/Books/GenreTaxonomyCustomFields.php' ] ],
    'component:meta-box' => [ $component, [ 'Book Options', 'y' ], [ 'src/Abstract/AbstractMetaBox.php', 'src/Books/BookOptionsMetaBox.php' ] ],
    'component:user-meta' => [ $component, [], [ 'src/Books/CustomUserMeta.php' ] ],
    'component:user-list-table' => [ $component, [], [ 'src/Abstract/AbstractUserListTable.php', 'src/Books/UserListTable.php' ] ],
    'component:ajax-controller' => [ $component, [ 'Books', 'y' ], [ 'src/Abstract/AbstractAjaxController.php', 'src/Books/BooksAjaxController.php' ] ],
    'component:rest-controller' => [ $component, [ 'Books', '/books/', 'y' ], [ 'src/Abstract/AbstractRestController.php', 'src/Books/BooksRestController.php' ] ],
    'component:http-api' => [ $component, [ 'Library', 'y' ], [ 'src/Abstract/AbstractHttpClient.php', 'src/Books/LibraryApi.php' ] ],
    'create:admin' => [ $plugin, [ 'Shop Settings', 'y', 'y' ], [
        'src/Abstract/AbstractAdminSettingsPageTab.php', 'src/Abstract/AbstractSettings.php',
        'src/Admin/AdminComponent.php', 'src/Admin/AdminSettingsPageContainer.php', 'src/Admin/Settings.php', 'src/Admin/Tabs/ShopSettings/MainSettingsTab.php',
    ] ],
    'create:email' => [ $plugin, [], [
        'assets/templates/emails/_layout.php', 'assets/templates/emails/email.css', 'assets/templates/emails/example.php',
        'src/Abstract/AbstractEmail.php', 'src/Emails/EmailsComponent.php', 'src/Emails/ExampleEmail.php',
    ] ],
    'create:block' => [ $plugin, [ 'Price Table', 'Shows prices', '', 'cart', 'price, "best" deal', 'y' ], [
        'assets/blocks/price-table/block.json', 'assets/blocks/price-table/build/index.asset.php', 'assets/blocks/price-table/edit.js',
        'assets/blocks/price-table/editor.scss', 'assets/blocks/price-table/index.js', 'assets/blocks/price-table/render.php',
        'assets/blocks/price-table/save.js', 'assets/blocks/price-table/style.scss',
        'src/Gutenberg/EditorSettings.php', 'src/Gutenberg/GutenbergComponent.php', 'src/Gutenberg/RegisterBlocks.php', 'src/Gutenberg/RegisterPatterns.php',
    ] ],
    'create:pattern' => [ $plugin, [ 'Shop Hero', 'A hero', 'featured', 'hero, shop', '', 'y' ], [ 'patterns/shop-hero.php' ] ],
    'create:elementor-module' => [ $plugin, [ 'Feature Cards', 'Cards', '', '', 'cards, features', 'y' ], [
        'elementor-widgets/feature-cards/css/_variables.scss', 'elementor-widgets/feature-cards/css/frontend.scss', 'elementor-widgets/feature-cards/js/frontend.js',
        'src/Elementor/ElementorComponent.php', 'src/Elementor/Widgets/FeatureCardsWidget.php',
    ] ],
    'create:bb-module' => [ $plugin, [ 'Photo Slider', 'Slides', 'Demo', 'Media', 'y' ], [
        'bb-modules/photo-slider/css/_variables.scss', 'bb-modules/photo-slider/css/frontend.responsive.scss', 'bb-modules/photo-slider/css/frontend.scss',
        'bb-modules/photo-slider/includes/frontend.css.php', 'bb-modules/photo-slider/includes/frontend.js.php', 'bb-modules/photo-slider/includes/frontend.php',
        'bb-modules/photo-slider/js/frontend.js', 'src/BeaverBuilder/BeaverBuilderComponent.php', 'src/BeaverBuilder/Modules/PhotoSliderModule.php',
    ] ],
    'create:bb-settings-form' => [ $plugin, [ 'Slide', 'slide-form', 'y' ], [ 'src/BeaverBuilder/Forms/SlideSettingsForm.php' ] ],
    'create:gravity-forms' => [ $plugin, [ 'My CRM', 'y', 'y' ], [
        'src/GravityForms/FilterEntryNotes.php', 'src/GravityForms/GravityFormsComponent.php', 'src/GravityForms/MyCrmFeedAddOn.php',
        'src/GravityForms/MyCrmSettings.php', 'src/GravityForms/MyCrmSettingsPage.php',
    ] ],
    'create:theme-component' => [ $plugin, [], [ 'src/Theme/Theme.php' ] ],
];

foreach ( $commands as $command => [ $dir, $answers, $expected ] ) {
    $before = read_tree( $plugin );
    wpgen( $dir, $command, $answers );
    $added = array_keys( array_diff_key( read_tree( $plugin ), $before ) );
    sort( $added );
    sort( $expected );
    same( "$command writes its files", $expected, $added );
}

// create:webpack adds what a plugin made before it lacks.
foreach ( [ 'webpack.config.js', 'package.json', 'assets/scripts/build-zip.js' ] as $file ) {
    unlink( "$plugin/$file" );
}
wpgen( $plugin, 'create:webpack' );
check( 'create:webpack restores the build', file_exists( "$plugin/webpack.config.js" ) && file_exists( "$plugin/package.json" ) && file_exists( "$plugin/assets/scripts/build-zip.js" ) );

// All 23 commands are covered: a new one has to be added here.
$covered = array_merge( [ 'config', 'create:plugin', 'create:webpack' ], array_keys( $commands ) );
preg_match_all( '/^((?:create|component):[\w-]+|config) /m', run_wpgen( PLUGINS, 'list --raw' )['output'], $match );
sort( $covered );
$listed = $match[1];
sort( $listed );
same( 'every command wpgen lists is tested here', $listed, $covered );
same( 'there are 23 commands', 23, count( $covered ) );

// ---- What was generated.
same( 'every generated file is complete and valid', [], problems_in( $plugin ) );

$tree   = read_tree( $plugin );
$strays = [];
foreach ( $tree as $file => $contents ) {
    if ( ! preg_match( '#^src/(?:(.+)/)?[^/]+\.php$#', $file, $match ) ) {
        continue;
    }
    $namespace = 'DemoShop' . ( empty( $match[1] ) ? '' : '\\' . str_replace( '/', '\\', $match[1] ) );
    if ( ! preg_match( '/^namespace ' . preg_quote( $namespace, '/' ) . ';\r?$/m', $contents ) ) {
        $strays[] = $file;
    }
}
same( 'every class is in the configured namespace, matching its folder', [], $strays );

$main = $tree['src/DemoShop.php'];
foreach ( [ 'Books\BooksComponent', 'Admin\AdminComponent', 'Emails\EmailsComponent', 'Gutenberg\GutenbergComponent', 'Elementor\ElementorComponent', 'BeaverBuilder\BeaverBuilderComponent', 'GravityForms\GravityFormsComponent' ] as $class ) {
    same( "$class is registered once in the main class", 1, substr_count( $main, "new $class;" ) );
}
$block = json_decode( $tree['assets/blocks/price-table/block.json'], true );
same( 'a blank block category becomes the plugin category', 'demo-shop', $block['category'] );
same( 'block keywords become a list, quotes removed', [ 'price', 'best deal' ], $block['keywords'] );
check( 'the REST route base has no slashes around it', str_contains( $tree['src/Books/BooksRestController.php'], "const ROUTE = '/books';" ) );
check( 'the meta box is attached to the post type found in the folder', str_contains( $tree['src/Books/BookOptionsMetaBox.php'], '[BookPostType::KEY]' ) );

// ---- Running everything again keeps every file as it is.
foreach ( array_keys( $tree ) as $file ) {
    if ( ! preg_match( '/(Component|DemoShop)\.php$|\.json$/', $file ) ) {
        file_put_contents( "$plugin/$file", $tree[ $file ] . "\n" . ( str_ends_with( $file, '.php' ) ? '// edited by hand' : '' ) );
    }
}
$edited = read_tree( $plugin );
foreach ( $commands as $command => [ $dir, $answers ] ) {
    // The extra "y" is for "appears to already exist ... Continue?".
    wpgen( $dir, $command, array_merge( $answers, [ 'y' ] ) );
}
wpgen( PLUGINS, 'create:plugin', [ 'Demo Shop', 'Another description', 'y' ] );
$again   = read_tree( $plugin );
unset( $again['composer-ran.txt'] );
$changed = array_keys( array_filter( $again, fn( $contents, $file ) => $contents !== ( $edited[ $file ] ?? null ), ARRAY_FILTER_USE_BOTH ) );
same( 'a second run changes no existing file, and registers nothing twice', [], $changed );
$result = run_wpgen( $plugin, 'create:webpack' );
check( 'create:webpack refuses a plugin that has a build', str_contains( $result['output'], 'already exists' ) && ! array_diff_assoc( $again, read_tree( $plugin ) ) );

// "No" to the same question stops before anything is written.
unlink( "$plugin/bb-modules/photo-slider/js/frontend.js" );
$result = run_wpgen( $plugin, 'create:bb-module', [ 'Photo Slider', 'Slides', 'Demo', 'Media', 'y', 'n' ] );
check( 'answering no to "already exists" writes nothing', str_contains( $result['output'], 'Quitting' ) && ! file_exists( "$plugin/bb-modules/photo-slider/js/frontend.js" ) );

// ---- A second settings page joins the first.
wpgen( $plugin, 'create:admin', [ "Editor's Tools", 'n', 'Media', 'y' ] );
$admin = file_get_contents( "$plugin/src/Admin/AdminComponent.php" );
same( 'a second settings page is added to AdminComponent', 2, substr_count( $admin, 'new AdminSettingsPageContainer([' ) );
check( 'a page under Media uses the slug WordPress has for it', str_contains( $admin, "'parent_slug' => 'upload.php'" ), $admin );
same( 'and the plugin is still valid', [], problems_in( $plugin ) );
