<?php
/**
 * Email layout wrapper. Receives the rendered body of a specific email
 * template via $content and wraps it with header / footer chrome.
 *
 * Classes only, no style attributes: the rules in email.css are inlined at
 * send time (see AbstractEmail::inline_css()).
 *
 * @var string $content  Rendered body from the specific email template.
 * @var string $subject
 * @var array  $data
 */
$site_name = get_bloginfo( 'name' );
$site_url  = home_url( '/' );
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc_html( $subject ); ?></title>
</head>
<body>
    <table role="presentation" class="email-wrap" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td align="center">
                <table role="presentation" class="email-card" width="600" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td class="email-header">
                            <a class="email-brand" href="<?php echo esc_url( $site_url ); ?>"><?php echo esc_html( $site_name ); ?></a>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-body">
                            <?php echo $content; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-footer">
                            You received this email from <a href="<?php echo esc_url( $site_url ); ?>"><?php echo esc_html( $site_name ); ?></a>.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
