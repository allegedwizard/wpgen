<?php
namespace {{ plugin_namespace }}\{{ component_name }};

use {{ plugin_namespace }}\Abstract\AbstractRestController;

class {{ controller_class }}RestController extends AbstractRestController
{
    /** Route base, relative to the plugin's REST namespace. */
    const ROUTE = '/{{ route_base }}';

    public function register_routes() {
        $this->register_route( static::ROUTE, \WP_REST_Server::READABLE, [$this, 'index'] );

        $this->register_route( static::ROUTE . '/(?P<id>\d+)', \WP_REST_Server::READABLE, [$this, 'show'], null, [
            'id' => [
                'type'              => 'integer',
                'required'          => true,
                'sanitize_callback' => 'absint',
            ],
        ] );
    }

    /**
     * GET {{ route_base }}
     */
    public function index( \WP_REST_Request $request ) {
        // Read through the component's post type model, never raw queries:
        // $items = array_map( [$this, 'prepare_item'], Widgets::all() );

        return $this->success( [] );
    }

    /**
     * GET {{ route_base }}/{id}
     */
    public function show( \WP_REST_Request $request ) {
        $id = $request->get_param( 'id' );

        if ( ! $id ) {
            return $this->error( 'not_found', __( 'Not found.', {{ plugin_constants_prefix }}TEXT_DOMAIN ), 404 );
        }

        return $this->success( [ 'id' => $id ] );
    }

    /**
     * Shape one model post for the response. Only expose what the client
     * needs; never return a raw WP_Post.
     *
     * @param \WP_Post $post A post prepared by the component's model.
     * @return array
     */
    protected function prepare_item( $post ) {
        return [
            'id'    => (int) $post->ID,
            'title' => $post->post_title,
        ];
    }
}
