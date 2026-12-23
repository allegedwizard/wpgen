<?php
/**
 * Stand-ins for the plugins and packages generated code extends or calls:
 * Beaver Builder, Elementor, Gravity Forms, wp-admin-options and the SVG
 * sanitizer. Each keeps what it was given so a test can look at it.
 */

namespace {
    class FLBuilder
    {
        public static function register_module( $class, $form ) { FakeWP::record( 'bb_module', new $class, $form ); }
        public static function register_settings_form( $key, $form ) { FakeWP::record( 'bb_form', $key, $form ); }
    }
    class FLBuilderModule
    {
        public function __construct( public $params = [] ) {}
    }

    class GFForms
    {
        public static function include_feed_addon_framework() {}
    }
    class GFAddOn
    {
        public static function register( $class ) { FakeWP::record( 'gf_addon', $class ); }
    }
    class GFFeedAddOn extends GFAddOn
    {
        public $notes = [];
        public function get_generic_map_fields( $feed, $name, $form, $entry ) { return [ 'email' => $entry['1'], 'first_name' => '' ]; }
        public function add_note( ...$note ) { $this->notes[] = $note; }
    }
    class GFSettings
    {
        public static function add_settings_page( $page, $handler ) { FakeWP::record( 'gf_settings', $page ); }
    }
    function rgars( $array, $path ) {
        foreach ( explode( '/', $path ) as $key ) {
            $array = $array[ $key ] ?? '';
        }
        return $array;
    }
}

namespace Elementor {
    class Controls_Manager
    {
        const TAB_CONTENT = 'content';
        const TAB_STYLE   = 'style';
        const TEXT        = 'text';
        const COLOR       = 'color';
    }
    class Group_Control_Typography
    {
        public static function get_type() { return 'typography'; }
    }
    abstract class Widget_Base
    {
        public $controls = [];
        public $settings = [];
        public function __construct( $data = [], $args = null ) {}
        public function start_controls_section( $id, $args ) {}
        public function end_controls_section() {}
        public function add_control( $id, $args ) { $this->controls[ $id ] = $args; }
        public function add_group_control( $type, $args ) { $this->controls[ $args['name'] ] = $args; }
        public function get_settings_for_display() { return $this->settings; }
        public function build() { $this->register_controls(); return $this->controls; }
        public function output() { $this->render(); }
        public function template() { $this->content_template(); }
    }
}

namespace AllegedWizard\WPAdminOptions\Fields {
    class InputOption
    {
        public function __construct( array $args ) { printf( '<input name="%s" value="%s">', \esc_attr( $args['key'] ), \esc_attr( is_array( $args['value'] ) ? json_encode( $args['value'] ) : $args['value'] ) ); }
    }
    class UserSelectOption extends InputOption {}
}

namespace AllegedWizard\WPAdminOptions\Structure {
    class OptionsContainer
    {
        public function __construct( array $args ) { call_user_func( $args['fields'] ); }
    }
}

namespace enshrined\svgSanitize {
    class Sanitizer
    {
        public function sanitize( $svg ) { return str_contains( $svg, '<svg' ) ? preg_replace( '#<script.*?</script>#is', '', $svg ) : false; }
    }
}
