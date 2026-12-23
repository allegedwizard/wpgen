<?php
/**
 * Names people really type: apostrophes, hyphens, ampersands, digits first,
 * several words. The generated code must stay valid.
 */

$plugin = create_plugin( "Marty's Pop-Up & Go", 'It\'s a "demo" \\ of */ things' );
same( 'the directory is a clean slug', PLUGINS . '/martys-pop-up-go', $plugin );
$config = json_decode( file_get_contents( "$plugin/wpgen.config.json" ), true );
same( 'the namespace is valid', 'MartysPopUpGo', $config['plugin_namespace'] );
same( 'the constant prefix is valid', 'MARTYS_POP_UP_GO_', $config['plugin_constants_prefix'] );
same( 'the filter prefix is valid', 'martys_pop_up_go_', $config['plugin_filter_prefix'] );
same( 'composer.json keeps the description, backslash included', 'It\'s a demo \\ of  things', json_decode( file_get_contents( "$plugin/composer.json" ), true )['description'] );

wpgen( $plugin, 'create:component', [ 'book clubs', 'y' ] );
check( 'a component of two words gets a valid class name', file_exists( "$plugin/src/BookClubs/BookClubsComponent.php" ) );
$component = "$plugin/src/BookClubs";

wpgen( $component, 'component:post-type', [ 'book_club', 'Book Club', 'Book Clubs', '', 'y' ] );
$post_type = (string) @file_get_contents( "$component/BookClubPostType.php" );
check( 'the class name of a two word post type has no space', str_contains( $post_type, 'class BookClubPostType ' ) );
check( 'but its label does', str_contains( $post_type, "const SINGULAR = 'Book Club';" ) );
check( 'its model extends the base under the plural name', str_contains( (string) @file_get_contents( "$component/BookClubs.php" ), 'class BookClubs extends' ) );
wpgen( $component, 'component:taxonomy', [ 'club-kind', "Club's Kind", "Clubs' Kinds", 'book_club', 'y' ] );
wpgen( $component, 'component:taxonomy-custom-fields', [ 'club-kind', "Club's Kind", 'y' ] );
wpgen( $component, 'component:meta-box', [ "Editor's Notes", 'y' ] );
$meta_box = (string) @file_get_contents( "$component/EditorsNotesMetaBox.php" );
check( 'a meta box title keeps its apostrophe', str_contains( $meta_box, "const TITLE = 'Editor\\'s Notes';" ), $meta_box );
check( 'and its id does not', str_contains( $meta_box, "const ID = 'editors_notes';" ), $meta_box );
wpgen( $component, 'component:ajax-controller', [ 'sign up', 'y' ] );
wpgen( $component, 'component:rest-controller', [ '3d models', 'models', 'y' ] );
check( 'a class name never starts with a digit', file_exists( "$component/_3dModelsRestController.php" ) );
wpgen( $component, 'component:http-api', [ 'mail-er', 'y' ] );
wpgen( $plugin, 'create:admin', [ 'Settings & Tools', 'n', 'Settings', 'y' ] );
check( 'a settings page slug is clean', str_contains( file_get_contents( "$plugin/src/Admin/AdminComponent.php" ), "'slug' => 'settings-tools'" ) );
wpgen( $plugin, 'create:block', [ "What's New", "It's new \\ now", '', '', "what's, new\\", 'y' ] );
$block = json_decode( file_get_contents( "$plugin/assets/blocks/what-s-new/block.json" ), true );
same( 'block.json holds the text as typed', [ "What's New", "It's new \\ now", [ "what's", 'new\\' ] ], [ $block['title'] ?? '', $block['description'] ?? '', $block['keywords'] ?? '' ] );
check( 'edit.js escapes the apostrophe', str_contains( file_get_contents( "$plugin/assets/blocks/what-s-new/edit.js" ), "__( 'What\\'s New content...'" ) );
check( 'a comment keeps it as typed', str_contains( file_get_contents( "$plugin/assets/blocks/what-s-new/edit.js" ), " * What's New - Editor" ) );
wpgen( $plugin, 'create:pattern', [ "Chef's Menu", 'Ends */ early ?> here', '', '', '', 'y' ] );
wpgen( $plugin, 'create:elementor-module', [ "Today's Deals", 'x', '', '', "deal's, end\\", 'y' ] );
wpgen( $plugin, 'create:bb-module', [ "Client's Quotes", "A client's words", "Marty's", "Marty's", 'y' ] );
wpgen( $plugin, 'create:bb-settings-form', [ 'my slide', "slide's", 'y' ] );
wpgen( $plugin, 'create:gravity-forms', [ "Bob's 1st CRM", 'y', 'y' ] );
wpgen( $plugin, 'create:email' );
wpgen( $plugin, 'create:theme-component' );
same( 'every file is valid', [], problems_in( $plugin ) );

$plugin = create_plugin( '3D Viewer' );
same( 'a plugin name may start with a digit', [], problems_in( $plugin ) );
check( 'its constants do not', str_contains( file_get_contents( "$plugin/3d-viewer.php" ), "define( '_3D_VIEWER_DIR'" ) );

$result = run_wpgen( PLUGINS, 'create:plugin', [ '???', 'x', 'y' ] );
check( 'a name with nothing usable in it is refused', 0 !== $result['code'] && str_contains( $result['output'], 'cannot be used as a name' ), $result );
same( 'and nothing lands in the plugins directory', [], glob( PLUGINS . '/*.*' ) );

// "Is everything correct?" no: change one answer.
$plugin = create_plugin();
wpgen( $plugin, 'create:component', [ 'Bokos', 'n', 'Component Name', 'Books', 'y' ] );
check( 'an answer can be corrected before anything is written', file_exists( "$plugin/src/Books/BooksComponent.php" ) && ! is_dir( "$plugin/src/Bokos" ) );
wpgen( $plugin, 'create:admin', [ 'Shop', 'y', 'n', 'Top Level Admin Page', 'n', 'n', 'Sub Level Admin Page', 'Tools', 'y' ] );
check( 'a question that depends on a corrected answer is asked', str_contains( file_get_contents( "$plugin/src/Admin/AdminComponent.php" ), "'parent_slug' => 'tools.php'" ) );
