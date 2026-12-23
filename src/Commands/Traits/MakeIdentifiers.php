<?php

namespace WPGen\Commands\Traits;

/**
 * Turns the names a person types ("Marty's Pop-Up Shop") into identifiers
 * that are safe in PHP code, file names and slugs. Plain names keep the
 * result they always had: "My Plugin" is still MyPlugin, my-plugin and
 * my_plugin.
 */
trait MakeIdentifiers
{
    /**
     * "Marty's Pop-Up Shop" becomes "MartysPopUpShop".
     *
     * @param string $name
     * @return string A valid PHP class name or namespace segment.
     */
    protected function toClassName( $name ) {
        $class = preg_replace( '/[^A-Za-z0-9_]+/', ' ', $this->toAscii( $name ) );
        $class = str_replace( ' ', '', ucwords( $class ) );
        $this->requireIdentifier( $class, $name );

        // PHP names cannot start with a digit.
        return ctype_digit( $class[0] ) ? '_' . $class : $class;
    }

    /**
     * "Marty's Pop-Up Shop" becomes "martys-pop-up-shop".
     *
     * @param string $name
     * @return string
     */
    protected function toSlug( $name ) {
        $slug = trim( preg_replace( '/[^a-z0-9_-]+/', '-', strtolower( $this->toAscii( $name ) ) ), '-' );
        $this->requireIdentifier( $slug, $name );
        return $slug;
    }

    /**
     * "Marty's Pop-Up Shop" becomes "martys_pop_up_shop".
     *
     * @param string $name
     * @return string
     */
    protected function toSnakeCase( $name ) {
        $snake = trim( preg_replace( '/[^a-z0-9_]+/', '_', strtolower( $this->toAscii( $name ) ) ), '_' );
        $this->requireIdentifier( $snake, $name );
        return $snake;
    }

    /**
     * Drop apostrophes and accents, so they do not split a word in two.
     */
    private function toAscii( $name ) {
        $name = str_replace( [ "'", "\u{2019}" ], '', trim( (string) $name ) );
        if ( function_exists( 'iconv' ) && preg_match( '/[^\x00-\x7F]/', $name ) ) {
            $ascii = @iconv( 'UTF-8', 'ASCII//TRANSLIT', $name );
            $name = false === $ascii ? $name : str_replace( [ "'", '"', '`', '^', '~' ], '', $ascii );
        }
        return $name;
    }

    private function requireIdentifier( $identifier, $name ) {
        if ( '' === $identifier ) {
            throw new \RuntimeException( "'{$name}' cannot be used as a name: it needs at least one letter from a to z, or a digit." );
        }
    }
}
