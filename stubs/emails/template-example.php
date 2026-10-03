<?php
/**
 * Example email body template. Wrapped by _layout.php.
 *
 * Classes only, no style attributes: the rules in email.css are inlined at
 * send time. Available classes: email-heading, email-text, email-muted,
 * email-action, email-button, email-link, email-details, email-quote.
 *
 * @var array $data  Expected keys: display_name, cta_url.
 */
$greeting_name = ! empty( $data['display_name'] ) ? $data['display_name'] : __( 'there', {{ plugin_constants_prefix }}TEXT_DOMAIN );
$cta_url       = ! empty( $data['cta_url'] ) ? $data['cta_url'] : '';
?>
<h2 class="email-heading">Hello from <?php echo esc_html( get_bloginfo( 'name' ) ); ?></h2>

<p class="email-text">Hi <?php echo esc_html( $greeting_name ); ?>,</p>

<p class="email-text">
    This is an example email body. Replace this template at
    <code>assets/templates/emails/example.php</code> and create new emails by
    extending <code>AbstractEmail</code>.
</p>

<?php if ( ! empty( $cta_url ) ) : ?>
<p class="email-action">
    <a class="email-button" href="<?php echo esc_url( $cta_url ); ?>">Take Action</a>
</p>

<p class="email-muted">
    Or copy and paste this link into your browser:<br>
    <a class="email-link" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_url ); ?></a>
</p>
<?php endif; ?>
