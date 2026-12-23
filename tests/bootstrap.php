<?php
/**
 * What every test file uses: check(), a throwaway copy of wpgen, and run_wpgen()
 * to run a command with typed answers.
 */

define( 'REPO', str_replace( '\\', '/', dirname( __DIR__ ) ) );
define( 'WORK', str_replace( '\\', '/', sys_get_temp_dir() ) . '/wpgen-tests-' . getmypid() );
define( 'PLUGINS', WORK . '/wp-content/plugins' );

// A warning or notice is a failure, not noise.
set_error_handler( function ( $level, $message, $file, $line ) {
    if ( ! ( error_reporting() & $level ) ) {
        return true;
    }
    throw new ErrorException( $message, 0, $level, $file, $line );
} );

function check( $what, $ok, $detail = null ) {
    echo ( $ok ? 'PASS ' : 'FAIL ' ) . $what;
    if ( ! $ok && null !== $detail ) {
        echo ' | got: ' . preg_replace( '/\s+/', ' ', is_string( $detail ) ? $detail : (string) json_encode( $detail ) );
    }
    echo "\n";
}

function same( $what, $expected, $actual ) {
    check( $what, $expected === $actual, $actual );
}

function delete_tree( $path ) {
    if ( ! is_dir( $path ) ) {
        return;
    }
    foreach ( scandir( $path ) as $name ) {
        if ( '.' === $name || '..' === $name ) {
            continue;
        }
        is_dir( "$path/$name" ) ? delete_tree( "$path/$name" ) : unlink( "$path/$name" );
    }
    rmdir( $path );
}

function copy_tree( $from, $to ) {
    is_dir( $to ) || mkdir( $to, 0777, true );
    foreach ( scandir( $from ) as $name ) {
        if ( '.' === $name || '..' === $name ) {
            continue;
        }
        is_dir( "$from/$name" ) ? copy_tree( "$from/$name", "$to/$name" ) : copy( "$from/$name", "$to/$name" );
    }
}

/** Every file below a directory: relative path => contents. */
function read_tree( $dir, $prefix = '' ) {
    $files = [];
    foreach ( is_dir( $dir ) ? scandir( $dir ) : [] as $name ) {
        if ( '.' === $name || '..' === $name ) {
            continue;
        }
        if ( is_dir( "$dir/$name" ) ) {
            $files += read_tree( "$dir/$name", "$prefix$name/" );
        } else {
            $files[ $prefix . $name ] = file_get_contents( "$dir/$name" );
        }
    }
    return $files;
}

// wpgen keeps its defaults next to the program, so the tests run a copy.
delete_tree( WORK );
foreach ( [ 'src', 'stubs', 'config' ] as $dir ) {
    copy_tree( REPO . "/$dir", WORK . "/wpgen/$dir" );
}
copy( REPO . '/wpgen', WORK . '/wpgen/wpgen' );
mkdir( WORK . '/wpgen/vendor' );
file_put_contents( WORK . '/wpgen/vendor/autoload.php', '<?php return require ' . var_export( REPO . '/vendor/autoload.php', true ) . ';' );
mkdir( PLUGINS, 0777, true );

// `composer install` writes a marker instead of downloading packages.
mkdir( WORK . '/bin' );
file_put_contents( WORK . '/bin/composer.bat', "@echo %* > composer-ran.txt\r\n" );
file_put_contents( WORK . '/bin/composer', "#!/bin/sh\necho \"\$*\" > composer-ran.txt\n" );
chmod( WORK . '/bin/composer', 0755 );

register_shutdown_function( function () {
    delete_tree( WORK );
} );

/**
 * Run a wpgen command as a person would, typing one answer per question.
 *
 * @param string $dir     Working directory.
 * @param string $command For example 'create:plugin' or 'create:plugin -n'.
 * @param array  $answers
 * @return array { code, output }
 */
function run_wpgen( $dir, $command, array $answers = [] ) {
    $env = [];
    foreach ( getenv() as $name => $value ) {
        $env[ strtoupper( $name ) ] = $value;
    }
    $env['PATH'] = WORK . '/bin' . PATH_SEPARATOR . $env['PATH'];

    $process = proc_open(
        array_merge( [ PHP_BINARY, '-d', 'display_errors=1', '-d', 'error_reporting=-1', '-d', 'log_errors=0', WORK . '/wpgen/wpgen' ], explode( ' ', $command ) ),
        [ [ 'pipe', 'r' ], [ 'file', WORK . '/output.txt', 'w' ], [ 'file', WORK . '/output.txt', 'a' ] ],
        $pipes,
        $dir,
        $env
    );
    fwrite( $pipes[0], $answers ? implode( "\n", $answers ) . "\n" : '' );
    fclose( $pipes[0] );

    // A command that never ends fails the test instead of hanging it.
    $code = -1;
    $stop = microtime( true ) + 30;
    while ( ( $status = proc_get_status( $process ) )['running'] && microtime( true ) < $stop ) {
        usleep( 5000 );
    }
    if ( $status['running'] ) {
        proc_terminate( $process, 9 );
    } else {
        $code = $status['exitcode'];
    }
    proc_close( $process );

    return [
        'code'   => $code,
        'output' => str_replace( "\r", '', file_get_contents( WORK . '/output.txt', false, null, 0, 100000 ) ),
    ];
}

/** Run a command that must succeed, without PHP warnings. */
function wpgen( $dir, $command, array $answers = [] ) {
    $result = run_wpgen( $dir, $command, $answers );
    if ( 0 !== $result['code'] || preg_match( '/(Warning|Notice|Deprecated|Fatal error):/', $result['output'] ) ) {
        check( "$command succeeds", false, substr( $result['output'], -600 ) );
    }
    return $result;
}

/** Answers saved by `config`, so create:plugin asks for a name and description only. */
function save_defaults() {
    file_put_contents( WORK . '/wpgen/defaults.json', json_encode( [
        'plugin_url'            => 'https://example.com/plugin',
        'plugin_author'         => 'Test Author',
        'plugin_author_url'     => 'https://example.com',
        'composer_vendor_name'  => 'testvendor',
        'composer_author_name'  => 'Tess Tester',
        'composer_author_email' => 'tess@example.com',
    ] ) );
}

/** Create a plugin and return its directory. */
function create_plugin( $name = 'Demo Shop', $description = 'A demo.' ) {
    save_defaults();
    $before = glob( PLUGINS . '/*' );
    wpgen( PLUGINS, 'create:plugin', [ $name, $description, 'y' ] );
    $new = array_values( array_diff( glob( PLUGINS . '/*' ), $before ) );
    return $new[0] ?? PLUGINS;
}

/**
 * Every generated file must be complete: PHP that parses and starts with
 * "<?php", JSON that decodes, and no placeholder left behind.
 *
 * @return string[] Problems found.
 */
function problems_in( $dir ) {
    $problems = [];
    $php      = [];

    foreach ( read_tree( $dir ) as $file => $contents ) {
        // `{{{ settings.title }}}` and `{{WRAPPER}}` belong to Elementor.
        if ( preg_match( '/(?<!\{)\{\{ \w+ \}\}/', $contents, $match ) ) {
            $problems[] = "$file still contains {$match[0]}";
        }
        if ( str_ends_with( $file, '.php' ) ) {
            $php[] = "$dir/$file";
            // A Beaver Builder module's frontend.php is an HTML template.
            if ( ! str_starts_with( $contents, '<?php' ) && ! preg_match( '#^bb-modules/[^/]+/includes/frontend\.php$#', $file ) ) {
                $problems[] = "$file does not start with <?php";
            }
        }
        if ( str_ends_with( $file, '.json' ) && null === json_decode( $contents ) ) {
            $problems[] = "$file is not valid JSON";
        }
    }

    // In groups, because Windows limits the length of a command line.
    foreach ( array_chunk( $php, 15 ) as $group ) {
        $output = [];
        exec( escapeshellarg( PHP_BINARY ) . ' -l ' . implode( ' ', array_map( 'escapeshellarg', $group ) ) . ' 2>&1', $output, $code );
        $valid = count( preg_grep( '/^No syntax errors detected/', $output ) );
        if ( 0 !== $code || count( $group ) !== $valid ) {
            $problems[] = 'php -l: ' . implode( ' ', preg_grep( '/^(No syntax errors detected.*)?$/', $output, PREG_GREP_INVERT ) );
        }
    }

    return array_values( $problems );
}
