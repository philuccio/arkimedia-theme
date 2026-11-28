<?php
/**
 * Menu desktop: classico (voci in alto) o hamburger a tutto schermo
 * con colonna voci + foto della pagina (Personalizza → Identità visiva → Header).
 *
 * @package Arkimedia
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Modalità del menu su desktop: 'classic' (default) o 'hamburger'.
 */
function ark_menu_desktop_mode(): string {
    $mode = get_theme_mod( 'ark_menu_desktop', 'classic' );
    return 'hamburger' === $mode ? 'hamburger' : 'classic';
}

/**
 * Larghezza della colonna voci nel menu desktop, in %: 40–70, default 55.
 */
function ark_menu_split(): int {
    return max( 40, min( 70, absint( get_theme_mod( 'ark_menu_split', 55 ) ) ) );
}

/**
 * URL (misura large) dell'immagine in evidenza, '' se non c'è.
 */
function ark_menu_image_url( int $post_id ): string {
    return $post_id ? (string) get_the_post_thumbnail_url( $post_id, 'large' ) : '';
}

// ── Classe sul body: accende l'impaginazione desktop nel CSS ────────────────
function ark_menu_desktop_body_class( array $classes ): array {
    if ( 'hamburger' === ark_menu_desktop_mode() ) {
        $classes[] = 'ark-menu-desktop-hamburger';
    }
    return $classes;
}
add_filter( 'body_class', 'ark_menu_desktop_body_class' );

// ── Proporzione colonne ─────────────────────────────────────────────────────
function ark_menu_split_css(): void {
    echo '<style id="ark-menu-split">:root{--ark-menu-split:' . ark_menu_split() . '%;}</style>' . "\n";
}
add_action( 'wp_head', 'ark_menu_split_css', 20 );

// ── Foto della pagina su ogni voce del menu principale ──────────────────────
function ark_menu_link_image( array $atts, $item, $args ): array {
    if ( 'primary' !== ( $args->theme_location ?? '' ) ) return $atts;
    $atts['data-ark-img'] = 'post_type' === $item->type ? ark_menu_image_url( (int) $item->object_id ) : '';
    return $atts;
}
add_filter( 'nav_menu_link_attributes', 'ark_menu_link_image', 10, 3 );
