<?php
/**
 * Runs every tests/test-*.php in its own PHP process and reports the result.
 *
 *     php tests/run.php              all files
 *     php tests/run.php settings     only files whose name contains "settings"
 *
 * The real wpgen program is run in a temporary folder with the answers typed
 * in by the test, and the plugins it writes are loaded against a small
 * stand-in for WordPress (fakewp.php). Nothing reaches the network: `composer`
 * is a stand-in too. wpgen's own defaults.json is never read or written.
 *
 * Exit code: 0 when everything passed, 1 otherwise.
 */

// Not over the web, should a checkout ever be served.
if ( 'cli' !== PHP_SAPI ) {
    exit;
}

// Child process: run one file, then say so. A test that ends early never
// prints the last line and so fails.
if ( '--file' === ( $argv[1] ?? '' ) ) {
    require __DIR__ . '/bootstrap.php';
    require $argv[2];
    echo "END OF FILE\n";
    exit( 0 );
}

if ( ! file_exists( dirname( __DIR__ ) . '/vendor/autoload.php' ) ) {
    fwrite( STDERR, "Run 'composer install' first.\n" );
    exit( 1 );
}

$filter = (string) ( $argv[1] ?? '' );
$start  = microtime( true );
$passed = 0;
$failed = 0;

$queue   = array_values( array_filter( glob( __DIR__ . '/test-*.php' ), fn( $file ) => '' === $filter || false !== strpos( basename( $file ), $filter ) ) );
$files   = count( $queue );
$running = [];

// Most of the time goes to starting wpgen, so three files run at once.
while ( $queue || $running ) {
    while ( $queue && count( $running ) < 3 ) {
        $file    = array_shift( $queue );
        $log     = tempnam( sys_get_temp_dir(), 'wpg' );
        $process = proc_open(
            [ PHP_BINARY, '-d', 'display_errors=1', '-d', 'log_errors=0', __FILE__, '--file', $file ],
            [ [ 'pipe', 'r' ], [ 'file', $log, 'w' ], [ 'file', $log, 'a' ] ],
            $pipes
        );
        fclose( $pipes[0] );
        $running[] = [ $file, $log, $process ];
    }

    usleep( 20000 );

    foreach ( $running as $i => [ $file, $log, $process ] ) {
        $status = proc_get_status( $process );
        if ( $status['running'] ) {
            continue;
        }
        proc_close( $process );
        $output = file( $log, FILE_IGNORE_NEW_LINES );
        unlink( $log );
        unset( $running[ $i ] );

        $passes   = count( preg_grep( '/^PASS /', $output ) );
        $failures = preg_grep( '/^FAIL /', $output );
        $finished = in_array( 'END OF FILE', $output, true ) && 0 === $status['exitcode'];

        if ( ! $finished ) {
            $rest       = array_values( array_filter( $output, fn( $line ) => ! preg_match( '/^PASS /', $line ) && '' !== trim( $line ) ) );
            $failures[] = 'FAIL stopped before the end of the file: ' . implode( "\n      ", array_slice( $rest, 0, 8 ) );
        } elseif ( 0 === $passes + count( $failures ) ) {
            $failures[] = 'FAIL the file checked nothing';
        }

        $passed += $passes;
        $failed += count( $failures );

        printf( "%-36s %3d passed, %d failed\n", basename( $file ), $passes, count( $failures ) );
        foreach ( $failures as $failure ) {
            echo '    ' . $failure . "\n";
        }
    }
}

if ( 0 === $files ) {
    echo "No test files match.\n";
    exit( 1 );
}

printf( "\n%s %d passed, %d failed in %d files, %.1f seconds.\n", $failed ? 'FAILED.' : 'OK.', $passed, $failed, $files, microtime( true ) - $start );
exit( $failed ? 1 : 0 );
