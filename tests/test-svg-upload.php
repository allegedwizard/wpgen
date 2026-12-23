<?php
/**
 * The generated SvgSupport: an SVG is only stored after it was sanitized,
 * whichever way it arrives and whatever the browser says it is.
 */

require __DIR__ . '/fakewp.php';

load_plugin( create_plugin() );

$evil   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 20"><script>alert(1)</script></svg>';
$tmp    = WORK . '/upload.tmp';
$upload = function ( $hook, $name, $type, $contents ) use ( $tmp ) {
    file_put_contents( $tmp, $contents );
    $file = apply_filters( $hook, [ 'name' => $name, 'type' => $type, 'tmp_name' => $tmp ] );
    return [ $file['error'] ?? null, file_get_contents( $tmp ) ];
};
$clean = str_replace( '<script>alert(1)</script>', '', $evil );

foreach ( [ 'wp_handle_upload_prefilter' => 'an upload', 'wp_handle_sideload_prefilter' => 'a REST or URL upload' ] as $hook => $what ) {
    same( "$what is sanitized", [ null, $clean ], $upload( $hook, 'a.svg', 'image/svg+xml', $evil ) );
    same( "$what sent as image/png is sanitized", [ null, $clean ], $upload( $hook, 'a.SVG', 'image/png', $evil ) );
    same( "$what without a type is sanitized", [ null, $clean ], $upload( $hook, 'a.svg', '', $evil ) );
}
[ $error, $contents ] = $upload( 'wp_handle_upload_prefilter', 'a.svg', 'image/svg+xml', 'not an image' );
check( 'an SVG that cannot be sanitized is refused', str_contains( (string) $error, 'could not be sanitized' ) );
same( 'another file is left alone', [ null, $evil ], $upload( 'wp_handle_upload_prefilter', 'a.txt', 'text/plain', $evil ) );
FakeWP::$caps = [];
[ $error ] = $upload( 'wp_handle_upload_prefilter', 'a.svg', 'image/svg+xml', $evil );
check( 'a user who may not upload is refused', str_contains( (string) $error, 'not allowed' ) );

$mimes = apply_filters( 'upload_mimes', [ 'png' => 'image/png' ] );
same( 'SVG joins the allowed types', 'image/svg+xml', $mimes['svg'] ?? null );
$type = fn( $data, $name, $mimes ) => array_intersect_key( apply_filters( 'wp_check_filetype_and_ext', $data, $tmp, $name, $mimes ), [ 'ext' => 1, 'type' => 1 ] );
$svg  = [ 'ext' => 'svg', 'type' => 'image/svg+xml' ];
$no   = [ 'ext' => false, 'type' => false ];
same( 'an SVG WordPress did not recognize is accepted by its name', $svg, $type( $no, 'a.svg', $mimes ) );
same( 'in capitals too', $svg, $type( $no, 'a.SVG', $mimes ) );
same( 'but not where SVG is not an allowed type', $no, $type( $no, 'a.svg', [ 'png' => 'image/png' ] ) );
same( 'another refused file stays refused', $no, $type( $no, 'a.php', $mimes ) );

$prepare = function ( $svg ) {
    file_put_contents( WORK . '/a.svg', $svg );
    FakeWP::$posts[3] = WORK . '/a.svg';
    return apply_filters( 'wp_prepare_attachment_for_js', [ 'url' => 'u' ], new WP_Post( [ 'ID' => 3, 'post_mime_type' => 'image/svg+xml' ] ) );
};
$response = $prepare( $clean );
same( 'the size comes from the viewBox', [ 40, 20, 'landscape' ], [ $response['width'], $response['height'], $response['orientation'] ] );
$response = $prepare( '<svg xmlns="http://www.w3.org/2000/svg" width="10px" height="30px"/>' );
same( 'or from width and height', [ 10, 30, 'portrait' ], [ $response['width'], $response['height'], $response['orientation'] ] );
check( 'a broken file still has a preview', ! isset( $prepare( '<svg' )['width'] ) );
