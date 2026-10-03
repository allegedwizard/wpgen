<?php
namespace {{ plugin_namespace }}\Abstract;

use Pelago\Emogrifier\CssInliner;

/**
 * Base class for transactional emails.
 *
 * Concrete emails extend this class, declare a subject and a template name,
 * then are sent like:
 *
 *   ( new MyEmail( $to_address, [ 'foo' => 'bar' ] ) )->send();
 *
 * Templates live under assets/templates/emails/ and are wrapped by _layout.php.
 *
 * Styling: templates use CSS classes, never inline style attributes. The
 * rules live in one stylesheet, assets/templates/emails/email.css, and are
 * inlined into the finished HTML at send time by Emogrifier
 * (pelago/emogrifier), because most email clients ignore <style> blocks.
 */
abstract class AbstractEmail
{
    protected string $to;
    protected array $data = [];

    public function __construct( string $to, array $data = [] ) {
        $this->to   = $to;
        $this->data = $data;
    }

    abstract protected function subject(): string;

    /**
     * Template file name (without .php) under assets/templates/emails/.
     */
    abstract protected function template(): string;

    protected function from_name(): string {
        return get_bloginfo( 'name' );
    }

    protected function from_address(): string {
        $host = wp_parse_url( home_url(), PHP_URL_HOST );
        return 'noreply@' . ( $host ?: 'localhost' );
    }

    protected function headers(): array {
        return [
            'Content-Type: text/html; charset=UTF-8',
            sprintf( 'From: %s <%s>', $this->from_name(), $this->from_address() ),
        ];
    }

    /**
     * Absolute path of the stylesheet inlined into every email.
     */
    protected function stylesheet(): string {
        return {{ plugin_constants_prefix }}DIR . 'assets/templates/emails/email.css';
    }

    public function send(): bool {
        $body = $this->render();
        if ( '' === $body ) {
            return false;
        }
        return wp_mail( $this->to, $this->subject(), $body, $this->headers() );
    }

    protected function render(): string {
        $template_file = {{ plugin_constants_prefix }}DIR . 'assets/templates/emails/' . $this->template() . '.php';
        if ( ! file_exists( $template_file ) ) {
            return '';
        }

        $data    = $this->data;
        $subject = $this->subject();

        ob_start();
        include $template_file;
        $content = ob_get_clean();

        $layout_file = {{ plugin_constants_prefix }}DIR . 'assets/templates/emails/_layout.php';
        if ( ! file_exists( $layout_file ) ) {
            return $this->inline_css( $content );
        }

        ob_start();
        include $layout_file;
        return $this->inline_css( ob_get_clean() );
    }

    /**
     * Inline the stylesheet's rules onto the matching elements. When
     * Emogrifier or the stylesheet is missing, or the markup cannot be
     * parsed, the email is still sent, just unstyled.
     */
    protected function inline_css( string $html ): string {
        $stylesheet = $this->stylesheet();
        if ( ! class_exists( CssInliner::class ) || ! is_readable( $stylesheet ) ) {
            return $html;
        }

        try {
            return CssInliner::fromHtml( $html )
                ->inlineCss( (string) file_get_contents( $stylesheet ) )
                ->render();
        } catch ( \Throwable $e ) {
            return $html;
        }
    }
}
