<?php
/**
 * Colori del tema — unica fonte per Personalizza, CSS del sito, editor e blocchi.
 *
 * I blocchi salvano i colori scelti dai pallini come `var(--color-<slug>)`:
 * cambiando un colore in Personalizza cambiano tutti i blocchi collegati.
 *
 * @package Arkimedia
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Elenco dei colori: slug => [ impostazione Personalizza, etichetta, default ].
 */
function ark_color_palette(): array {
    return [
        'primary'    => [ 'ark_color_primary',    __( 'Primario',           'arkimedia' ), '#1a1a2e' ],
        'accent'     => [ 'ark_color_accent',     __( 'Accent',             'arkimedia' ), '#e94560' ],
        'text'       => [ 'ark_color_text',       __( 'Testo',              'arkimedia' ), '#1a1a1a' ],
        'text-light' => [ 'ark_color_text_light', __( 'Testo secondario',   'arkimedia' ), '#555555' ],
        'bg'         => [ 'ark_color_bg',         __( 'Sfondo',             'arkimedia' ), '#ffffff' ],
        'bg-alt'     => [ 'ark_color_bg_alt',     __( 'Sfondo alternativo', 'arkimedia' ), '#f5f5f5' ],
        'border'     => [ 'ark_color_border',     __( 'Bordi',              'arkimedia' ), '#e5e5e5' ],
        'footer-bg'  => [ 'ark_color_footer_bg',  __( 'Sfondo footer',      'arkimedia' ), '#0a0a0a' ],
    ];
}

/**
 * Valori attuali: slug => esadecimale.
 */
function ark_color_values(): array {
    $values = [];
    foreach ( ark_color_palette() as $slug => [ $setting, , $default ] ) {
        $values[ $slug ] = sanitize_hex_color( get_theme_mod( $setting, $default ) ) ?: $default;
    }
    return $values;
}

/**
 * Regola `:root` con le variabili --color-*.
 */
function ark_color_props_css(): string {
    $css = '';
    foreach ( ark_color_values() as $slug => $hex ) {
        $css .= "--color-{$slug}:{$hex};";
    }
    return ":root{{$css}}";
}

// ── Editor: variabili nel canvas e pallini nei pannelli ─────────────────────
function ark_editor_color_props(): void {
    if ( ! is_admin() ) return;
    wp_register_style( 'ark-color-props', false, [], null );
    wp_enqueue_style( 'ark-color-props' );
    wp_add_inline_style( 'ark-color-props', ark_color_props_css() );
}
add_action( 'enqueue_block_assets', 'ark_editor_color_props' );

function ark_editor_color_palette(): void {
    $palette = [];
    $values  = ark_color_values();
    foreach ( ark_color_palette() as $slug => [ , $label ] ) {
        $palette[] = [ 'slug' => $slug, 'name' => $label, 'color' => $values[ $slug ] ];
    }
    wp_register_script( 'ark-color-palette', false, [], null, false );
    wp_enqueue_script( 'ark-color-palette' );
    wp_add_inline_script( 'ark-color-palette', 'window.arkPalette=' . wp_json_encode( $palette ) . ';' );
}
add_action( 'enqueue_block_editor_assets', 'ark_editor_color_palette' );

// ── Stessi colori anche nei blocchi standard di WordPress ───────────────────
function ark_core_color_palette(): void {
    $values  = ark_color_values();
    $palette = [];
    foreach ( ark_color_palette() as $slug => [ , $label ] ) {
        $palette[] = [ 'name' => $label, 'slug' => $slug, 'color' => $values[ $slug ] ];
    }
    add_theme_support( 'editor-color-palette', $palette );
}
add_action( 'after_setup_theme', 'ark_core_color_palette', 20 );

/**
 * Lo stile inline dei blocchi passa da safecss_filter_attr(), che scarta rgb()/rgba()/hsl().
 * Li accettiamo quando contengono solo numeri, così i colori trasparenti non spariscono.
 */
function ark_allow_css_color_functions( bool $allow, string $test ): bool {
    if ( $allow ) return true;
    $stripped = preg_replace( '/\b(?:rgba?|hsla?)\(\s*[0-9.,%\s\/deg+-]*\)/i', '', $test );
    return null !== $stripped && 0 === preg_match( '%[\\\\(&=}]|/\*%', $stripped );
}
add_filter( 'safecss_filter_attr_allow_css', 'ark_allow_css_color_functions', 10, 2 );
