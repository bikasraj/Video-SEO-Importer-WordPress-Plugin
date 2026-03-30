<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VSI_Video_Meta {

    /**
     * Detect video platform and extract embed info
     */
    public function extract( $url ) {
        $url = trim( $url );
        if ( empty( $url ) ) return false;

        $meta = array(
            'url'         => $url,
            'platform'    => 'unknown',
            'video_id'    => '',
            'embed_url'   => '',
            'thumbnail'   => '',
            'iframe_code' => '',
            'is_valid'    => false,
        );

        if ( $this->is_youtube( $url ) ) {
            return $this->get_youtube_meta( $url, $meta );
        } elseif ( $this->is_vimeo( $url ) ) {
            return $this->get_vimeo_meta( $url, $meta );
        } elseif ( $this->is_dailymotion( $url ) ) {
            return $this->get_dailymotion_meta( $url, $meta );
        } elseif ( $this->is_facebook_video( $url ) ) {
            return $this->get_facebook_meta( $url, $meta );
        } elseif ( $this->is_twitter_video( $url ) ) {
            return $this->get_twitter_meta( $url, $meta );
        } elseif ( $this->is_instagram( $url ) ) {
            return $this->get_instagram_meta( $url, $meta );
        } elseif ( $this->is_direct_video( $url ) ) {
            return $this->get_direct_meta( $url, $meta );
        } else {
            // Step 1: Try oEmbed
            $oembed_result = $this->try_oembed( $url, $meta );
            if ( $oembed_result && $oembed_result['is_valid'] ) {
                return $oembed_result;
            }
            // Step 2: Scrape the webpage and find embedded video
            return $this->scrape_webpage_for_video( $url, $meta );
        }
    }

    private function is_youtube( $url ) {
        return preg_match( '/(?:youtube\.com|youtu\.be)/i', $url );
    }

    private function is_vimeo( $url ) {
        return preg_match( '/vimeo\.com/i', $url );
    }

    private function is_dailymotion( $url ) {
        return preg_match( '/dailymotion\.com/i', $url );
    }

    private function is_facebook_video( $url ) {
        return preg_match( '/(?:facebook\.com|fb\.watch).*(?:video|watch)/i', $url );
    }

    private function is_twitter_video( $url ) {
        return preg_match( '/(?:twitter\.com|x\.com).*\/status\//i', $url );
    }

    private function is_instagram( $url ) {
        return preg_match( '/instagram\.com\/(?:p|reel|tv)\//i', $url );
    }

    private function is_direct_video( $url ) {
        return preg_match( '/\.(mp4|webm|ogg|ogv|avi|mov|mkv)(\?.*)?$/i', $url );
    }

    // ─── Facebook ────────────────────────────────────────────────────────────
    private function get_facebook_meta( $url, $meta ) {
        $meta['platform']    = 'facebook';
        $meta['embed_url']   = $url;
        $encoded             = urlencode( $url );
        $meta['iframe_code'] = '<div class="vsi-video-container vsi-platform-facebook">
            <iframe src="https://www.facebook.com/plugins/video.php?href=' . $encoded . '&show_text=false&width=1280"
                frameborder="0" allowfullscreen allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"
                loading="lazy"></iframe>
        </div>';
        $meta['is_valid']    = true;
        return $meta;
    }

    // ─── Twitter / X ─────────────────────────────────────────────────────────
    private function get_twitter_meta( $url, $meta ) {
        $meta['platform']    = 'twitter';
        $meta['embed_url']   = $url;
        // Use Twitter oEmbed
        $oembed_url = 'https://publish.twitter.com/oembed?url=' . urlencode( $url ) . '&omit_script=true';
        $response   = wp_remote_get( $oembed_url, array( 'timeout' => 10 ) );
        if ( ! is_wp_error( $response ) ) {
            $data = json_decode( wp_remote_retrieve_body( $response ), true );
            if ( ! empty( $data['html'] ) ) {
                $meta['iframe_code'] = '<div class="vsi-video-container vsi-platform-twitter" style="padding-bottom:0;height:auto;">' . $data['html'] . '</div>';
                $meta['is_valid']    = true;
                return $meta;
            }
        }
        // Fallback: embed as blockquote link
        $meta['iframe_code'] = '<div class="vsi-video-container vsi-platform-twitter" style="padding-bottom:0;height:auto;">
            <blockquote class="twitter-tweet"><a href="' . esc_url( $url ) . '"></a></blockquote>
            <script async src="https://platform.twitter.com/widgets.js"></script>
        </div>';
        $meta['is_valid'] = true;
        return $meta;
    }

    // ─── Instagram ───────────────────────────────────────────────────────────
    private function get_instagram_meta( $url, $meta ) {
        $meta['platform']    = 'instagram';
        $meta['embed_url']   = $url;
        // Clean URL — remove query params for embed
        $clean_url = strtok( $url, '?' );
        $clean_url = rtrim( $clean_url, '/' );
        $meta['iframe_code'] = '<div class="vsi-video-container vsi-platform-instagram" style="padding-bottom:0;height:auto;">
            <blockquote class="instagram-media" data-instgrm-captioned data-instgrm-permalink="' . esc_url( $clean_url ) . '/?utm_source=ig_embed" style="width:100%;">
                <a href="' . esc_url( $clean_url ) . '">View on Instagram</a>
            </blockquote>
            <script async src="//www.instagram.com/embed.js"></script>
        </div>';
        $meta['is_valid'] = true;
        return $meta;
    }

    /**
     * ─── MAIN SCRAPER ────────────────────────────────────────────────────────
     * Kisi bhi webpage ko fetch karo aur video dhundho:
     * 1. YouTube/Vimeo embed iframes
     * 2. <video> tags with src
     * 3. og:video meta tag
     * 4. JSON-LD VideoObject
     * 5. data-src video attributes
     * 6. Fallback: webpage ko iframe mein dikhao
     */
    public function scrape_webpage_for_video( $url, $meta ) {
        $response = wp_remote_get( $url, array(
            'timeout'    => 15,
            'user-agent' => 'Mozilla/5.0 (compatible; WordPress/' . get_bloginfo('version') . '; +' . home_url() . ')',
            'headers'    => array(
                'Accept'          => 'text/html,application/xhtml+xml',
                'Accept-Language' => 'en-US,en;q=0.9',
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            // Network error — fallback to iframe of original URL
            return $this->fallback_iframe( $url, $meta, 'Network error: ' . $response->get_error_message() );
        }

        $body = wp_remote_retrieve_body( $response );
        if ( empty( $body ) ) {
            return $this->fallback_iframe( $url, $meta, 'Empty page response' );
        }

        // ── 1. Extract page title & OG meta ──────────────────────────────
        $page_title = '';
        $og_image   = '';
        $og_desc    = '';
        $og_video   = '';

        if ( preg_match( '/<title[^>]*>(.*?)<\/title>/si', $body, $m ) ) {
            $page_title = html_entity_decode( trim( $m[1] ), ENT_QUOTES, 'UTF-8' );
        }
        if ( preg_match( '/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\'][^>]*>/i', $body, $m ) ) {
            $og_image = $m[1];
        } elseif ( preg_match( '/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\'][^>]*>/i', $body, $m ) ) {
            $og_image = $m[1];
        }
        if ( preg_match( '/<meta[^>]+property=["\']og:description["\'][^>]+content=["\']([^"\']+)["\'][^>]*>/i', $body, $m ) ) {
            $og_desc = html_entity_decode( trim( $m[1] ), ENT_QUOTES, 'UTF-8' );
        } elseif ( preg_match( '/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:description["\'][^>]*>/i', $body, $m ) ) {
            $og_desc = html_entity_decode( trim( $m[1] ), ENT_QUOTES, 'UTF-8' );
        }
        if ( preg_match( '/<meta[^>]+(?:property=["\']og:video(?::url)?["\']|name=["\']og:video["\'])[^>]+content=["\']([^"\']+)["\'][^>]*>/i', $body, $m ) ) {
            $og_video = $m[1];
        }

        $meta['scraped_title']       = $page_title;
        $meta['scraped_description'] = $og_desc;
        if ( $og_image ) $meta['thumbnail'] = $og_image;

        // ── 2. Look for YouTube embed inside the page ─────────────────────
        $yt_patterns = array(
            '/(?:youtube\.com\/embed\/|youtu\.be\/)([a-zA-Z0-9_-]{11})/i',
            '/youtube\.com\/watch\?v=([a-zA-Z0-9_-]{11})/i',
            '/["\'](https?:\/\/(?:www\.)?youtu(?:be\.com\/watch\?v=|\.be\/)([a-zA-Z0-9_-]{11}))["\']/',
        );
        foreach ( $yt_patterns as $pat ) {
            if ( preg_match( $pat, $body, $m ) ) {
                $yt_id = end( $m );
                $fake_url = 'https://www.youtube.com/watch?v=' . $yt_id;
                $result   = $this->get_youtube_meta( $fake_url, $meta );
                if ( $result ) {
                    $result['platform'] = 'youtube_embedded';
                    $result['source_page'] = $url;
                    return $result;
                }
            }
        }

        // ── 3. Look for Vimeo embed ───────────────────────────────────────
        if ( preg_match( '/player\.vimeo\.com\/video\/(\d+)/i', $body, $m ) ||
             preg_match( '/vimeo\.com\/(?:video\/)?(\d+)/i', $body, $m ) ) {
            $fake_url = 'https://vimeo.com/' . $m[1];
            $result   = $this->get_vimeo_meta( $fake_url, $meta );
            if ( $result ) {
                $result['source_page'] = $url;
                return $result;
            }
        }

        // ── 4. Look for <video> tag with src ─────────────────────────────
        if ( preg_match( '/<video[^>]*>.*?<source[^>]+src=["\']([^"\']+\.(?:mp4|webm|ogg)[^"\']*)["\'][^>]*>/si', $body, $m ) ||
             preg_match( '/<video[^>]+src=["\']([^"\']+\.(?:mp4|webm|ogg)[^"\']*)["\'][^>]*>/i', $body, $m ) ) {
            $video_src = $this->resolve_url( $m[1], $url );
            $result    = $this->get_direct_meta( $video_src, $meta );
            $result['source_page'] = $url;
            return $result;
        }

        // ── 5. og:video direct link ───────────────────────────────────────
        if ( ! empty( $og_video ) ) {
            if ( $this->is_direct_video( $og_video ) ) {
                $result = $this->get_direct_meta( $og_video, $meta );
                $result['source_page'] = $url;
                return $result;
            }
            // og:video could be an embed URL
            $meta['embed_url']   = $og_video;
            $meta['platform']    = 'og_video';
            $meta['iframe_code'] = $this->build_iframe( $og_video, 'og_video' );
            $meta['is_valid']    = true;
            $meta['source_page'] = $url;
            return $meta;
        }

        // ── 6. JSON-LD VideoObject ────────────────────────────────────────
        if ( preg_match_all( '/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/si', $body, $matches ) ) {
            foreach ( $matches[1] as $json_str ) {
                $json = json_decode( trim( $json_str ), true );
                if ( ! $json ) continue;
                $items = isset( $json[0] ) ? $json : array( $json );
                foreach ( $items as $item ) {
                    $type = $item['@type'] ?? '';
                    if ( in_array( $type, array( 'VideoObject', 'Video' ) ) ) {
                        $embed  = $item['embedUrl']  ?? $item['contentUrl'] ?? '';
                        $thumb  = is_array( $item['thumbnailUrl'] ?? '' ) ? $item['thumbnailUrl'][0] : ( $item['thumbnailUrl'] ?? '' );
                        if ( $embed ) {
                            $meta['embed_url']   = $embed;
                            $meta['platform']    = 'jsonld';
                            if ( $thumb ) $meta['thumbnail'] = $thumb;
                            $meta['iframe_code'] = $this->build_iframe( $embed, 'jsonld' );
                            $meta['is_valid']    = true;
                            $meta['source_page'] = $url;
                            return $meta;
                        }
                    }
                }
            }
        }

        // ── 7. Look for iframe with video-like src ────────────────────────
        if ( preg_match_all( '/<iframe[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $body, $iframes ) ) {
            foreach ( $iframes[1] as $iframe_src ) {
                // Skip ads, analytics, social buttons
                if ( preg_match( '/(?:ads|analytics|facebook\.com\/plugins\/like|twitter\.com\/widgets|google\.com\/recaptcha)/i', $iframe_src ) ) continue;
                if ( preg_match( '/(?:player|video|embed|watch|stream|media)/i', $iframe_src ) ) {
                    $iframe_src = $this->resolve_url( $iframe_src, $url );
                    $meta['embed_url']   = $iframe_src;
                    $meta['platform']    = 'page_iframe';
                    $meta['iframe_code'] = $this->build_iframe( $iframe_src, 'page_iframe' );
                    $meta['is_valid']    = true;
                    $meta['source_page'] = $url;
                    return $meta;
                }
            }
        }

        // ── 8. data-src / data-video-src attributes ───────────────────────
        $data_patterns = array(
            '/data-(?:video-src|src|embed-url)=["\']([^"\']+\.(?:mp4|webm|m3u8)[^"\']*)["\']/i',
            '/data-(?:video-id|videoid)=["\']([a-zA-Z0-9_-]{10,})["\']/i',
        );
        foreach ( $data_patterns as $pat ) {
            if ( preg_match( $pat, $body, $m ) ) {
                $dsrc = $this->resolve_url( $m[1], $url );
                if ( $this->is_direct_video( $dsrc ) ) {
                    $result = $this->get_direct_meta( $dsrc, $meta );
                    $result['source_page'] = $url;
                    return $result;
                }
            }
        }

        // ── 9. Final fallback: embed the whole page as iframe ─────────────
        return $this->fallback_iframe( $url, $meta, 'Video auto-detect nahi hua, page iframe mein dikh raha hai.' );
    }

    /**
     * Fallback: show the original page inside a responsive iframe
     */
    private function fallback_iframe( $url, $meta, $note = '' ) {
        $meta['platform']    = 'webpage';
        $meta['embed_url']   = $url;
        $meta['iframe_code'] = '<div class="vsi-video-container vsi-platform-webpage">
            <iframe src="' . esc_url( $url ) . '"
                frameborder="0"
                allowfullscreen
                loading="lazy"
                sandbox="allow-scripts allow-same-origin allow-presentation allow-popups"
                title="Embedded Page"
            ></iframe>
        </div>';
        $meta['is_valid']    = true;
        $meta['note']        = $note;
        return $meta;
    }

    /**
     * Resolve relative URL to absolute
     */
    private function resolve_url( $href, $base ) {
        if ( preg_match( '/^https?:\/\//i', $href ) ) return $href;
        if ( substr( $href, 0, 2 ) === '//' ) return 'https:' . $href;
        $parsed = parse_url( $base );
        $scheme = $parsed['scheme'] ?? 'https';
        $host   = $parsed['host']   ?? '';
        if ( substr( $href, 0, 1 ) === '/' ) return $scheme . '://' . $host . $href;
        $path = isset( $parsed['path'] ) ? dirname( $parsed['path'] ) : '';
        return $scheme . '://' . $host . $path . '/' . ltrim( $href, '/' );
    }

    private function get_youtube_id( $url ) {
        $patterns = array(
            '/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/',
        );
        foreach ( $patterns as $p ) {
            if ( preg_match( $p, $url, $m ) ) return $m[1];
        }
        return '';
    }

    private function get_youtube_meta( $url, $meta ) {
        $vid = $this->get_youtube_id( $url );
        if ( ! $vid ) return false;

        $meta['platform']  = 'youtube';
        $meta['video_id']  = $vid;
        $meta['embed_url'] = "https://www.youtube.com/embed/{$vid}?rel=0&showinfo=0&modestbranding=1";
        $meta['thumbnail'] = "https://img.youtube.com/vi/{$vid}/maxresdefault.jpg";
        $meta['iframe_code'] = $this->build_iframe( $meta['embed_url'], 'youtube' );
        $meta['is_valid']  = true;

        // Try to get better thumbnail
        $hq_thumb = "https://img.youtube.com/vi/{$vid}/hqdefault.jpg";
        $meta['thumbnail_hq'] = $hq_thumb;

        return $meta;
    }

    private function get_vimeo_meta( $url, $meta ) {
        preg_match( '/vimeo\.com\/(?:video\/)?(\d+)/i', $url, $m );
        if ( empty( $m[1] ) ) return false;

        $vid = $m[1];
        $meta['platform']    = 'vimeo';
        $meta['video_id']    = $vid;
        $meta['embed_url']   = "https://player.vimeo.com/video/{$vid}?color=e63946&byline=0&portrait=0";
        $meta['iframe_code'] = $this->build_iframe( $meta['embed_url'], 'vimeo' );
        $meta['is_valid']    = true;

        // Fetch Vimeo oEmbed for thumbnail
        $oembed = wp_remote_get( "https://vimeo.com/api/oembed.json?url=" . urlencode( $url ) . "&width=1280" );
        if ( ! is_wp_error( $oembed ) ) {
            $data = json_decode( wp_remote_retrieve_body( $oembed ), true );
            if ( ! empty( $data['thumbnail_url'] ) ) {
                $meta['thumbnail'] = preg_replace( '/_\d+\.\w+$/', '_1280.jpg', $data['thumbnail_url'] );
            }
        }
        return $meta;
    }

    private function get_dailymotion_meta( $url, $meta ) {
        preg_match( '/dailymotion\.com\/video\/([a-z0-9]+)/i', $url, $m );
        if ( empty( $m[1] ) ) return false;

        $vid = $m[1];
        $meta['platform']    = 'dailymotion';
        $meta['video_id']    = $vid;
        $meta['embed_url']   = "https://www.dailymotion.com/embed/video/{$vid}";
        $meta['thumbnail']   = "https://www.dailymotion.com/thumbnail/video/{$vid}";
        $meta['iframe_code'] = $this->build_iframe( $meta['embed_url'], 'dailymotion' );
        $meta['is_valid']    = true;
        return $meta;
    }

    private function get_direct_meta( $url, $meta ) {
        $meta['platform']    = 'direct';
        $meta['embed_url']   = $url;
        $meta['iframe_code'] = '<video class="vsi-direct-player" controls preload="metadata" playsinline>
            <source src="' . esc_url( $url ) . '" type="video/' . $this->get_mime( $url ) . '">
            Aapka browser video nahi chal sakta.
        </video>';
        $meta['is_valid']    = true;
        return $meta;
    }

    private function try_oembed( $url, $meta ) {
        $oembed = _wp_oembed_get_object();
        $html   = $oembed->get_html( $url );
        if ( $html ) {
            $meta['platform']    = 'oembed';
            $meta['iframe_code'] = $html;
            $meta['is_valid']    = true;
        }
        return $meta;
    }

    private function build_iframe( $embed_url, $platform ) {
        return '<div class="vsi-video-container vsi-platform-' . esc_attr( $platform ) . '">
            <iframe 
                src="' . esc_url( $embed_url ) . '" 
                frameborder="0" 
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
                allowfullscreen
                loading="lazy"
                title="Video Player"
            ></iframe>
        </div>';
    }

    private function get_mime( $url ) {
        if ( preg_match( '/\.webm/i', $url ) ) return 'webm';
        if ( preg_match( '/\.ogg|\.ogv/i', $url ) ) return 'ogg';
        return 'mp4';
    }

    /**
     * Download and set thumbnail as featured image
     */
    public function set_featured_image( $post_id, $thumbnail_url, $title ) {
        if ( empty( $thumbnail_url ) ) return false;

        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $tmp = download_url( $thumbnail_url );
        if ( is_wp_error( $tmp ) ) return false;

        $file_array = array(
            'name'     => sanitize_file_name( $title . '-thumbnail.jpg' ),
            'tmp_name' => $tmp,
        );

        $id = media_handle_sideload( $file_array, $post_id, $title . ' Thumbnail' );
        @unlink( $tmp );

        if ( is_wp_error( $id ) ) return false;
        return set_post_thumbnail( $post_id, $id );
    }
}
