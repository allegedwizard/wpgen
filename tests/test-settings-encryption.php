<?php
/**
 * The generated AbstractSettings keeps listed keys encrypted. What was saved
 * must come back, whatever random bytes the encryption happened to use.
 */

require __DIR__ . '/fakewp.php';

$plugin = create_plugin();
wpgen( $plugin, 'create:admin', [ 'Shop', 'y', 'y' ] );
load_plugin( $plugin );

class SecretSettings extends DemoShop\Abstract\AbstractSettings
{
    const OPTION_KEY          = 'secrets';
    const PREFIX              = 'secret_';
    const ENCRYPTION_CONSTANT = 'made-up-salt';
    protected $encrypted_keys = [ 'token' ];
    protected function get_defaults() { return [ 'token' => '', 'plain' => 'p' ]; }
    public function token() { return $this->get_setting( 'token' ); }

    /** What encrypt() produces with a chosen IV. */
    public function encrypt_with_iv( $value, $iv ) {
        return base64_encode( $iv . '::' . openssl_encrypt( $value, 'aes-256-cbc', $this->get_encryption_key(), 0, $iv ) );
    }
}

$wrong = 0;
$plain = 0;
$seen  = [];
for ( $i = 0; $i < 3000; $i++ ) {
    $secret = "key-$i::" . str_repeat( 'x', $i % 40 );
    SecretSettings::get()->set( [ 'token' => $secret ] );
    $stored = FakeWP::$options['secrets']['token'];
    $plain += str_contains( $stored . base64_decode( $stored ), "key-$i" ) ? 1 : 0;
    $wrong += SecretSettings::get()->token() === $secret ? 0 : 1;
    $seen[ $stored ] = true;
}
same( '3000 saves all read back', 0, $wrong );
same( 'none is stored readable', 0, $plain );
same( 'no two saves store the same text', 3000, count( $seen ) );

$random = str_repeat( "\x01", 16 );
foreach ( [
    'contains ::'                => substr_replace( $random, '::', 5, 2 ),
    'starts with ::'             => substr_replace( $random, '::', 0, 2 ),
    'ends with :'                => substr_replace( $random, ':', 15, 1 ),
    'ends with ::'               => substr_replace( $random, '::', 14, 2 ),
    'is nothing but colons'      => str_repeat( ':', 16 ),
    'holds zero bytes'           => str_repeat( "\0", 16 ),
] as $what => $iv ) {
    FakeWP::$options['secrets'] = [ 'token' => SecretSettings::get()->encrypt_with_iv( 's3cret', $iv ) ];
    same( "a value whose IV $what reads back", 's3cret', SecretSettings::get()->token() );
}

// Another setting saved later does not disturb the secret.
SecretSettings::get()->set( [ 'plain' => 'changed' ] );
same( 'the secret survives saving another setting', [ 's3cret', 'changed' ], [ SecretSettings::get()->token(), SecretSettings::get()->all()['plain'] ] );
SecretSettings::get()->set( [ 'token' => '' ] );
same( 'an empty secret is stored empty', '', FakeWP::$options['secrets']['token'] );

// ---- Tampered and foreign values
$stored = SecretSettings::get()->encrypt_with_iv( 's3cret', $random );
$load   = function ( $value ) {
    FakeWP::$options['secrets'] = [ 'token' => $value ];
    return SecretSettings::get()->token();
};
$raw = base64_decode( $stored );
same( 'a shortened value is not decrypted', false, $load( base64_encode( substr( $raw, 0, -4 ) ) ) );
same( 'a value with a broken body is not decrypted', false, $load( base64_encode( substr( $raw, 0, 18 ) . '!!!!' ) ) );
$cipher = base64_decode( substr( $raw, 18 ) );
$leaks  = 0;
for ( $i = 0; $i < 16; $i++ ) {
    $changed_iv       = $random;
    $changed_iv[ $i ] = chr( ord( $random[ $i ] ) ^ 0x04 );
    $changed          = $cipher;
    $changed[ $i ]    = chr( ord( $cipher[ $i ] ) ^ 0x04 );
    $leaks += 's3cret' === $load( base64_encode( $changed_iv . '::' . base64_encode( $cipher ) ) ) ? 1 : 0;
    $leaks += 's3cret' === $load( base64_encode( $random . '::' . base64_encode( $changed ) ) ) ? 1 : 0;
}
same( 'changing any byte of the IV or the body never gives the secret back, nor a PHP warning', 0, $leaks );
same( 'a value saved before encryption was switched on is still readable', 'plain-old-key', $load( 'plain-old-key' ) );
$colons = base64_encode( 'abc::def' );
same( 'even when it happens to decode to something with ::', $colons, $load( $colons ) );

class OtherSalt extends SecretSettings
{
    const ENCRYPTION_CONSTANT = 'another-salt';
}
FakeWP::$options['secrets'] = [ 'token' => $stored ];
check( 'another salt does not read it', 's3cret' !== OtherSalt::get()->token() );

foreach ( [ 'OPTION_KEY', 'PREFIX', 'ENCRYPTION_CONSTANT' ] as $constant ) {
    eval( "class No$constant extends SecretSettings { const $constant = ''; }" );
    try {
        ( "No$constant" )::get();
        check( "a settings class without $constant is refused", false );
    } catch ( RuntimeException $e ) {
        check( "a settings class without $constant is refused", str_contains( $e->getMessage(), $constant ) );
    }
}
