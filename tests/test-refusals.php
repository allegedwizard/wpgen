<?php
/**
 * Commands run from the wrong place, or without anyone to answer, stop
 * before writing anything.
 */

save_defaults();
$plugin    = create_plugin();
wpgen( $plugin, 'create:component', [ 'Books', 'y' ] );
$before = read_tree( WORK . '/wp-content' );

$create = [ 'create:component', 'create:admin', 'create:email', 'create:block', 'create:pattern', 'create:elementor-module', 'create:bb-module', 'create:bb-settings-form', 'create:gravity-forms', 'create:theme-component', 'create:webpack' ];
$answers = [ 'One', 'Two', 'Three', 'Four', 'Five', 'y', 'y', 'y' ];

foreach ( $create as $command ) {
    $result = run_wpgen( PLUGINS, $command, $answers );
    check( "$command is refused outside a plugin", 1 === $result['code'] && str_contains( $result['output'], 'Run command from plugin root directory' ), $result );
}

$component = [ 'component:post-type', 'component:post-type-list-table', 'component:taxonomy', 'component:taxonomy-custom-fields', 'component:meta-box', 'component:user-meta', 'component:user-list-table', 'component:ajax-controller', 'component:rest-controller', 'component:http-api' ];
foreach ( $component as $command ) {
    $result = run_wpgen( $plugin, $command, $answers );
    check( "$command is refused outside a component", 1 === $result['code'] && str_contains( $result['output'], 'within a component directory' ), $result );
}
same( 'a refused command writes nothing', $before, read_tree( WORK . '/wp-content' ) );
check( 'and leaves no empty directory behind', ! is_dir( "$plugin/Abstract" ) && ! is_dir( PLUGINS . '/Abstract' ) && ! is_dir( PLUGINS . '/src' ) );

mkdir( WORK . '/elsewhere/a/b/Books', 0777, true );
touch( WORK . '/elsewhere/a/b/Books/BooksComponent.php' );
$result = run_wpgen( WORK . '/elsewhere/a/b/Books', 'component:user-meta' );
check( 'a component of a plugin wpgen did not make is refused', 1 === $result['code'] && str_contains( $result['output'], 'cannot locate wpgen.config.json' ), $result );
same( 'and is left alone', [ 'BooksComponent.php' => '' ], read_tree( WORK . '/elsewhere/a/b/Books' ) );

$result = run_wpgen( WORK . '/elsewhere', 'create:plugin', [ 'n' ] );
check( 'create:plugin asks before writing outside a plugins directory', str_contains( $result['output'], 'do not appear to be in a WordPress plugin directory' ) && ! glob( WORK . '/elsewhere/*.json' ), $result );

// ---- Nobody to answer.
$defaults = file_get_contents( WORK . '/wpgen/defaults.json' );
foreach ( [ 'config', 'create:plugin', ...$create ] as $command ) {
    $result = run_wpgen( 'config' === $command || 'create:plugin' === $command ? PLUGINS : $plugin, "$command --no-interaction" );
    check( "$command --no-interaction is refused", 0 !== $result['code'] && str_contains( $result['output'], 'cannot run with --no-interaction' ), $result );
}
foreach ( $component as $command ) {
    $result = run_wpgen( "$plugin/src/Books", "$command -n" );
    check( "$command -n is refused", 0 !== $result['code'] && str_contains( $result['output'], 'cannot run with --no-interaction' ), $result );
}
same( 'the saved defaults survive config --no-interaction', $defaults, file_get_contents( WORK . '/wpgen/defaults.json' ) );
same( 'nothing was written', $before, read_tree( WORK . '/wp-content' ) );
$result = run_wpgen( PLUGINS, 'create:plugin', [ 'Half', 'Answered' ] );
check( 'answers that stop half way write nothing', 0 !== $result['code'] && str_contains( $result['output'], 'Not confirmed. Nothing was written.' ) && ! is_dir( PLUGINS . '/half' ), $result );
$result = run_wpgen( PLUGINS, 'list -n' );
same( 'list still works without interaction', 0, $result['code'] );
