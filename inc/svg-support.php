<?php
/**
 * Caricamento SVG (solo amministratori) con pulizia del file e misure dal viewBox.
 *
 * @package Arkimedia
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function ark_svg_allowed(): bool {
    return current_user_can( 'manage_options' );
}

// ── Tipo di file ammesso ─────────────────────────────────────────────────────
function ark_svg_mimes( array $mimes ): array {
    if ( ark_svg_allowed() ) {
        $mimes['svg'] = 'image/svg+xml';
    }
    return $mimes;
}
add_filter( 'upload_mimes', 'ark_svg_mimes' );

// Alcuni server riconoscono l'SVG come text/plain o text/xml: lo confermiamo noi.
function ark_svg_check_filetype( array $data, string $file, string $filename, $mimes ): array {
    if ( ! $data['type'] && ark_svg_allowed() && 'svg' === strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) {
        $data['ext']             = 'svg';
        $data['type']            = 'image/svg+xml';
        $data['proper_filename'] = $data['proper_filename'] ?? false;
    }
    return $data;
}
add_filter( 'wp_check_filetype_and_ext', 'ark_svg_check_filetype', 10, 4 );

// ── Pulizia al caricamento ───────────────────────────────────────────────────
function ark_svg_sanitize_upload( array $file ): array {
    $is_svg = 'image/svg+xml' === ( $file['type'] ?? '' )
        || 'svg' === strtolower( pathinfo( $file['name'] ?? '', PATHINFO_EXTENSION ) );
    if ( ! $is_svg || empty( $file['tmp_name'] ) ) return $file;

    if ( ! ark_svg_allowed() ) {
        $file['error'] = __( 'Solo gli amministratori possono caricare file SVG.', 'arkimedia' );
        return $file;
    }

    $clean = ark_svg_sanitize( (string) file_get_contents( $file['tmp_name'] ) );
    if ( null === $clean ) {
        $file['error'] = __( 'Il file SVG non è valido o contiene elementi non ammessi.', 'arkimedia' );
        return $file;
    }
    file_put_contents( $file['tmp_name'], $clean );
    return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'ark_svg_sanitize_upload' );

/**
 * Restituisce l'SVG ripulito, o null se il file non è un SVG valido.
 */
function ark_svg_sanitize( string $svg ): ?string {
    // Niente DOCTYPE/ENTITY: chiude la porta agli attacchi XXE.
    if ( '' === trim( $svg ) || preg_match( '/<!DOCTYPE|<!ENTITY/i', $svg ) ) return null;
    if ( ! class_exists( 'DOMDocument' ) ) return null;

    $dom      = new DOMDocument();
    $previous = libxml_use_internal_errors( true );
    $loaded   = $dom->loadXML( $svg, LIBXML_NONET );
    libxml_clear_errors();
    libxml_use_internal_errors( $previous );

    if ( ! $loaded || ! $dom->documentElement || 'svg' !== strtolower( $dom->documentElement->localName ) ) return null;

    $blocked_tags = [ 'script', 'foreignobject', 'iframe', 'embed', 'object', 'audio', 'video', 'handler', 'listener' ];
    $xpath        = new DOMXPath( $dom );

    foreach ( iterator_to_array( $xpath->query( '//*' ) ) as $node ) {
        if ( in_array( strtolower( $node->localName ), $blocked_tags, true ) ) {
            $node->parentNode->removeChild( $node );
            continue;
        }
        foreach ( iterator_to_array( $node->attributes ) as $attr ) {
            $name  = strtolower( $attr->localName );
            $value = preg_replace( '/[\s\x00-\x1f]+/', '', strtolower( $attr->value ) );

            $is_event  = str_starts_with( $name, 'on' );
            $is_link   = in_array( $name, [ 'href', 'src' ], true );
            $bad_link  = $is_link && '' !== $value && ! str_starts_with( $value, '#' ) && ! str_starts_with( $value, 'data:image/' );
            $bad_value = str_contains( $value, 'javascript:' ) || str_contains( $value, 'expression(' );

            if ( $is_event || $bad_link || $bad_value ) {
                $node->removeAttributeNode( $attr );
            }
        }
        // Blocchi <style>: niente import o url esterni/javascript.
        if ( 'style' === strtolower( $node->localName ) ) {
            $node->textContent = preg_replace( '/@import[^;]*;?|url\(\s*[\'"]?\s*(?!#)[^)]*\)|expression\([^)]*\)/i', '', $node->textContent );
        }
    }

    return $dom->saveXML( $dom->documentElement );
}

// ── Misure dal viewBox (WordPress non sa leggerle da un SVG) ─────────────────
function ark_svg_dimensions( string $path ): array {
    if ( ! is_readable( $path ) ) return [ 0, 0 ];
    $svg = (string) file_get_contents( $path, false, null, 0, 4096 );
    if ( ! preg_match( '/<svg\b[^>]*>/is', $svg, $tag ) ) return [ 0, 0 ];
    $tag = $tag[0];

    $num = fn( $attr ) => preg_match( '/\b' . $attr . '\s*=\s*["\']\s*([0-9.]+)(?:px)?\s*["\']/i', $tag, $m ) ? (float) $m[1] : 0;
    $w   = $num( 'width' );
    $h   = $num( 'height' );

    if ( ( ! $w || ! $h ) && preg_match( '/\bviewBox\s*=\s*["\']\s*[-0-9.]+[\s,]+[-0-9.]+[\s,]+([0-9.]+)[\s,]+([0-9.]+)/i', $tag, $vb ) ) {
        $w = (float) $vb[1];
        $h = (float) $vb[2];
    }
    return [ (int) round( $w ), (int) round( $h ) ];
}

function ark_svg_is_attachment( int $id ): bool {
    return 'image/svg+xml' === get_post_mime_type( $id );
}

function ark_svg_metadata( $metadata, int $attachment_id ) {
    if ( ! ark_svg_is_attachment( $attachment_id ) ) return $metadata;
    [ $w, $h ] = ark_svg_dimensions( (string) get_attached_file( $attachment_id ) );
    $metadata           = is_array( $metadata ) ? $metadata : [];
    $metadata['width']  = $w;
    $metadata['height'] = $h;
    $metadata['file']   = _wp_relative_upload_path( (string) get_attached_file( $attachment_id ) );
    return $metadata;
}
add_filter( 'wp_generate_attachment_metadata', 'ark_svg_metadata', 10, 2 );

// Per gli SVG caricati prima di questa versione, senza misure salvate.
function ark_svg_image_src( $image, $attachment_id ) {
    if ( ! $image || ! ark_svg_is_attachment( (int) $attachment_id ) || ( $image[1] > 1 && $image[2] > 1 ) ) return $image;
    [ $w, $h ] = ark_svg_dimensions( (string) get_attached_file( $attachment_id ) );
    if ( $w && $h ) {
        $image[1] = $w;
        $image[2] = $h;
    }
    return $image;
}
add_filter( 'wp_get_attachment_image_src', 'ark_svg_image_src', 10, 2 );

// Anteprima nella Libreria media.
function ark_svg_media_js( array $response, $attachment ): array {
    if ( 'image/svg+xml' !== ( $response['mime'] ?? '' ) ) return $response;
    [ $w, $h ] = ark_svg_dimensions( (string) get_attached_file( $attachment->ID ) );
    $w = $w ?: 300;
    $h = $h ?: 300;
    $response['width']  = $w;
    $response['height'] = $h;
    $response['sizes']  = [
        'full' => [ 'url' => $response['url'], 'width' => $w, 'height' => $h, 'orientation' => $w >= $h ? 'landscape' : 'portrait' ],
    ];
    return $response;
}
add_filter( 'wp_prepare_attachment_for_js', 'ark_svg_media_js', 10, 2 );
