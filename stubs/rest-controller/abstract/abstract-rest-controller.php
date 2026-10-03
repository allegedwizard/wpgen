<?php
namespace {{ plugin_namespace }}\Abstract;

/**
 * Base class for REST API controllers.
 *
 * A concrete controller declares its routes in register_routes() with
 * register_route(), and each route callback returns $this->success( ... )
 * or $this->error( ... ):
 *
 *   $this->register_route( '/widgets', \WP_REST_Server::READABLE, [$this, 'index'] );
 *   $this->register_route( '/widgets/(?P<id>\d+)', \WP_REST_Server::EDITABLE, [$this, 'update'], $this->require_capability( 'edit_posts' ) );
 *
 * Routes are public unless a permission callback is passed. Never rely on
 * the frontend to hide a route: every route that changes or reveals private
 * data must pass require_login(), require_capability() or its own callback.
 */
abstract class AbstractRestController
{
    /** Namespace and version every route of this plugin registers under. */
    const REST_NAMESPACE = '{{ plugin_text_domain }}/v1';

    public function __construct() {
        add_action( 'rest_api_init', [$this, 'register_routes'] );
    }

    /**
     * Declare this controller's routes with register_route().
     */
    abstract public function register_routes();

    /**
     * Register one route.
     *
     * @param string        $route               Route relative to the namespace, with a leading slash.
     * @param string        $methods             \WP_REST_Server::READABLE, CREATABLE, EDITABLE, DELETABLE or ALLMETHODS.
     * @param callable      $callback            Receives the \WP_REST_Request.
     * @param callable|null $permission_callback Null makes the route public.
     * @param array         $args                Argument schema (type, required, sanitize_callback, validate_callback).
     */
    protected function register_route( $route, $methods, $callback, $permission_callback = null, $args = [] ) {
        register_rest_route( static::REST_NAMESPACE, $route, [
            'methods'             => $methods,
            'callback'            => $callback,
            'permission_callback' => $permission_callback ?: '__return_true',
            'args'                => $args,
        ] );
    }

    /**
     * Permission callback: any logged-in user.
     *
     * @return callable
     */
    protected function require_login() {
        return function() {
            if ( ! is_user_logged_in() ) {
                return $this->error( 'not_logged_in', __( 'You must be logged in.', {{ plugin_constants_prefix }}TEXT_DOMAIN ), 401 );
            }
            return true;
        };
    }

    /**
     * Permission callback: a logged-in user holding a capability.
     *
     * @param string $capability
     * @return callable
     */
    protected function require_capability( $capability ) {
        return function() use ( $capability ) {
            if ( ! is_user_logged_in() ) {
                return $this->error( 'not_logged_in', __( 'You must be logged in.', {{ plugin_constants_prefix }}TEXT_DOMAIN ), 401 );
            }
            if ( ! current_user_can( $capability ) ) {
                return $this->error( 'forbidden', __( 'You are not allowed to do that.', {{ plugin_constants_prefix }}TEXT_DOMAIN ), 403 );
            }
            return true;
        };
    }

    /**
     * A successful response.
     *
     * @param mixed $data
     * @param int   $status
     * @return \WP_REST_Response
     */
    protected function success( $data = [], $status = 200 ) {
        return new \WP_REST_Response( $data, $status );
    }

    /**
     * A successful list response carrying the pagination headers WordPress
     * core uses (X-WP-Total, X-WP-TotalPages).
     *
     * @param array $items
     * @param int   $total    Total matching items across all pages.
     * @param int   $per_page
     * @return \WP_REST_Response
     */
    protected function paginated( array $items, $total, $per_page ) {
        $response = new \WP_REST_Response( $items, 200 );
        $response->header( 'X-WP-Total', (int) $total );
        $response->header( 'X-WP-TotalPages', $per_page > 0 ? (int) ceil( $total / $per_page ) : 1 );
        return $response;
    }

    /**
     * An error response.
     *
     * @param string $code    Machine-readable code, e.g. "not_found".
     * @param string $message Human-readable message.
     * @param int    $status  HTTP status.
     * @param array  $data    Extra data, e.g. per-field validation messages.
     * @return \WP_Error
     */
    protected function error( $code, $message, $status = 400, $data = [] ) {
        return new \WP_Error( $code, $message, array_merge( $data, [ 'status' => (int) $status ] ) );
    }
}
