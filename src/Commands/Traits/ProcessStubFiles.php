<?php

namespace WPGen\Commands\Traits;

/**
 * Handles processing stub files.
 *
 * Trait ProcessStubFiles
 * @package WPGen\Commands\Traits
 */
trait ProcessStubFiles
{
    /**
     * Perform string replacements against option keys/values. An answer that
     * lands inside a quoted string is escaped for that string, so "Editor's
     * Notes" does not end it early.
     *
     * @param string $content
     * @param string $file Stub file name; its extension says how to escape.
     * @return string
     */
    protected function replaceValues( $content, $file = '' ) {

        $values = [];
        foreach ( $this->options as $key => $data ) {
            $values["{{ $key }}"] = (string) ( $data['value'] ?? '' );
        }

        switch ( pathinfo( $file, PATHINFO_EXTENSION ) ) {
            case 'php':
                return $this->replacePhpValues( $content, $values );
            case 'js':
                return $this->replaceJsValues( $content, $values );
            case 'json':
                return strtr( $content, $this->escapeJsonValues( $values ) );
        }

        return strtr( $content, $values );
    }

    private function replacePhpValues( $content, $values ) {
        $single = array_map( fn( $value ) => addcslashes( $value, "\\'" ), $values );
        $double = array_map( fn( $value ) => addcslashes( $value, '\\"$' ), $values );

        $output = '';
        foreach ( token_get_all( $content ) as $token ) {
            if ( ! is_array( $token ) ) {
                $output .= $token;
            } elseif ( T_CONSTANT_ENCAPSED_STRING === $token[0] ) {
                $output .= strtr( $token[1], "'" === $token[1][0] ? $single : $double );
            } elseif ( T_ENCAPSED_AND_WHITESPACE === $token[0] ) {
                $output .= strtr( $token[1], $double );
            } else {
                $output .= $token[1];
            }
        }

        // What is left is outside strings: names in code, comments and HTML.
        return strtr( $output, $values );
    }

    private function replaceJsValues( $content, $values ) {
        return preg_replace_callback( '/^.*$/m', function( $line ) use ( $values ) {
            $output = '';
            foreach ( preg_split( '/(\{\{ \w+ \}\})/', $line[0], -1, PREG_SPLIT_DELIM_CAPTURE ) as $part ) {
                if ( ! isset( $values[$part] ) ) {
                    $output .= $part;
                    continue;
                }
                $quoted = 1 === preg_match_all( "/(?<!\\\\)'/", $output ) % 2;
                $output .= $quoted ? addcslashes( $values[$part], "\\'" ) : $values[$part];
            }
            return $output;
        }, $content );
    }

    /**
     * Keys ending in _json already hold JSON and are written as they are.
     */
    private function escapeJsonValues( $values ) {
        foreach ( $values as $search => $value ) {
            if ( ! str_ends_with( $search, '_json }}' ) ) {
                $values[$search] = substr( json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), 1, -1 );
            }
        }
        return $values;
    }

    /**
     * Loop through array of stub files, perform value
     * replacements, then store file to target destinations.
     *
     * @param $stub_path
     * @param $target_path
     * @param $files
     * @param bool $overwrite
     */
    protected function processFiles( $stub_path, $target_path, $files, $overwrite = false ) {

        // Process files.
        foreach ( $files as $file ) {

            // Read source file.
            $data = file_get_contents( $stub_path . $file['source'] );

            // Replace values.
            $data = $this->replaceValues( $data, $file['source'] );

            // Skip if file already exists.
            if ( !$overwrite && file_exists( $target_path . $file['target'] ) ) {
                continue;
            }

            // Store file.
            file_put_contents( $target_path . $file['target'], $data );
        }
    }
}