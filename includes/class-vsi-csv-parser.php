<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VSI_CSV_Parser {

    /**
     * Parse uploaded CSV or Excel file
     * Returns array of rows or WP_Error
     */
    public function parse_file( $file_path, $file_type ) {
        if ( $file_type === 'csv' ) {
            return $this->parse_csv( $file_path );
        } elseif ( in_array( $file_type, array( 'xlsx', 'xls' ) ) ) {
            return $this->parse_excel( $file_path );
        }
        return new WP_Error( 'invalid_file', 'Sirf CSV ya Excel file upload karo.' );
    }

    private function parse_csv( $file_path ) {
        $rows = array();
        if ( ( $handle = fopen( $file_path, 'r' ) ) === false ) {
            return new WP_Error( 'file_open_error', 'File open nahi ho saki.' );
        }

        $headers = null;
        while ( ( $data = fgetcsv( $handle, 2000, ',' ) ) !== false ) {
            if ( ! $headers ) {
                $headers = array_map( 'trim', array_map( 'strtolower', $data ) );
                continue;
            }
            if ( count( $data ) === count( $headers ) ) {
                $rows[] = array_combine( $headers, array_map( 'trim', $data ) );
            }
        }
        fclose( $handle );

        if ( empty( $rows ) ) {
            return new WP_Error( 'empty_file', 'CSV file mein koi data nahi mila.' );
        }
        return $rows;
    }

    private function parse_excel( $file_path ) {
        // PhpSpreadsheet nahi hai to CSV fallback
        // Hum tab-separated ya semicolon CSV bhi try karte hain
        $rows = array();
        if ( ( $handle = fopen( $file_path, 'r' ) ) === false ) {
            return new WP_Error( 'file_open_error', 'File open nahi ho saki.' );
        }

        $headers = null;
        while ( ( $line = fgets( $handle ) ) !== false ) {
            $line = trim( $line );
            if ( empty( $line ) ) continue;

            // Detect delimiter
            if ( $headers === null ) {
                if ( substr_count( $line, "\t" ) > substr_count( $line, "," ) ) {
                    $delimiter = "\t";
                } else {
                    $delimiter = ",";
                }
            }
            $data = str_getcsv( $line, $delimiter );

            if ( ! $headers ) {
                $headers = array_map( 'trim', array_map( 'strtolower', $data ) );
                continue;
            }
            if ( count( $data ) === count( $headers ) ) {
                $rows[] = array_combine( $headers, array_map( 'trim', $data ) );
            }
        }
        fclose( $handle );

        if ( empty( $rows ) ) {
            return new WP_Error( 'empty_file', 'File mein koi data nahi mila.' );
        }
        return $rows;
    }

    /**
     * Validate and normalize a single row
     */
    public function normalize_row( $row ) {
        $normalized = array(
            'video_url'   => '',
            'title'       => '',
            'description' => '',
            'tags'        => '',
            'category'    => '',
            'focus_keyword' => '',
        );

        // Map common column name variations
        $url_keys   = array( 'video_url', 'url', 'video', 'link', 'video url', 'video link' );
        $title_keys = array( 'title', 'post_title', 'name', 'video_title', 'post title' );
        $desc_keys  = array( 'description', 'desc', 'content', 'body', 'post_content' );
        $tags_keys  = array( 'tags', 'tag', 'keywords', 'label' );
        $cat_keys   = array( 'category', 'cat', 'categories', 'genre' );
        $kw_keys    = array( 'focus_keyword', 'focus keyword', 'seo_keyword', 'keyword', 'main_keyword' );

        foreach ( $row as $key => $val ) {
            $key_lower = strtolower( trim( $key ) );
            if ( in_array( $key_lower, $url_keys ) )   $normalized['video_url']   = $val;
            if ( in_array( $key_lower, $title_keys ) )  $normalized['title']       = $val;
            if ( in_array( $key_lower, $desc_keys ) )   $normalized['description'] = $val;
            if ( in_array( $key_lower, $tags_keys ) )   $normalized['tags']        = $val;
            if ( in_array( $key_lower, $cat_keys ) )    $normalized['category']    = $val;
            if ( in_array( $key_lower, $kw_keys ) )     $normalized['focus_keyword'] = $val;
        }

        return $normalized;
    }

    /**
     * Generate sample CSV content for download
     */
    public static function get_sample_csv() {
        $rows = array(
            array( 'video_url', 'title', 'description', 'tags', 'category', 'focus_keyword' ),
            array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'Amazing Tutorial Video', 'Is video mein hum sikhenge...', 'tutorial,learning,tips', 'Education', 'tutorial video' ),
            array( 'https://vimeo.com/148751763', 'Nature Documentary Clip', 'Beautiful nature scenes from around the world', 'nature,documentary,wildlife', 'Nature', 'nature documentary' ),
            array( 'https://www.youtube.com/watch?v=example', 'Cooking Recipe Video', 'Ghar pe banao yeh amazing dish', 'cooking,recipe,food', 'Food', 'easy recipe' ),
        );

        $output = '';
        foreach ( $rows as $row ) {
            $output .= implode( ',', array_map( function($cell) {
                return '"' . str_replace( '"', '""', $cell ) . '"';
            }, $row ) ) . "\n";
        }
        return $output;
    }
}
