<?php
/**
 * Customizer — Colori, Tipografia, Splash Page, Footer.
 *
 * @package Arkimedia
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function ark_customizer( WP_Customize_Manager $wp_customize ): void {

    // ════════════════════════════════════════════════════════════════════
    // PANNELLO IDENTITÀ VISIVA
    // ════════════════════════════════════════════════════════════════════
    $wp_customize->add_panel( 'ark_identity', [
        'title'    => __( 'Identità visiva', 'arkimedia' ),
        'priority' => 25,
    ] );

    // ── SEZIONE: Colori ──────────────────────────────────────────────────
    $wp_customize->add_section( 'ark_colors', [
        'title'    => __( 'Colori', 'arkimedia' ),
        'panel'    => 'ark_identity',
        'priority' => 10,
    ] );

    $color_settings = [];
    foreach ( ark_color_palette() as [ $setting, $label, $default ] ) {
        /* translators: %s: nome del colore */
        $color_settings[ $setting ] = [ sprintf( __( 'Colore %s', 'arkimedia' ), strtolower( $label ) ), $default ];
    }

    foreach ( $color_settings as $id => [ $label, $default ] ) {
        $wp_customize->add_setting( $id, [
            'default'           => $default,
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control(
            new WP_Customize_Color_Control( $wp_customize, $id, [
                'label'   => $label,
                'section' => 'ark_colors',
            ] )
        );
    }

    // ── SEZIONE: Header ──────────────────────────────────────────────────
    $wp_customize->add_section( 'ark_header', [
        'title'    => __( 'Header', 'arkimedia' ),
        'panel'    => 'ark_identity',
        'priority' => 15,
    ] );

    $wp_customize->add_setting( 'ark_menu_desktop', [
        'default'           => 'classic',
        'sanitize_callback' => fn( $v ) => in_array( $v, [ 'classic', 'hamburger' ], true ) ? $v : 'classic',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'ark_menu_desktop', [
        'label'   => __( 'Menu desktop', 'arkimedia' ),
        'section' => 'ark_header',
        'type'    => 'select',
        'choices' => [
            'classic'   => __( 'Classico (voci in alto)', 'arkimedia' ),
            'hamburger' => __( 'Hamburger a tutto schermo', 'arkimedia' ),
        ],
    ] );

    $wp_customize->add_setting( 'ark_menu_split', [
        'default'           => 55,
        'sanitize_callback' => fn( $v ) => max( 40, min( 70, absint( $v ) ) ),
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'ark_menu_split', [
        'label'       => __( 'Larghezza colonna voci (%)', 'arkimedia' ),
        'description' => __( 'Solo con il menu hamburger su desktop: la foto prende lo spazio restante.', 'arkimedia' ),
        'section'     => 'ark_header',
        'type'        => 'range',
        'input_attrs' => [ 'min' => 40, 'max' => 70, 'step' => 5, 'data-unit' => '%' ],
    ] );

    // ── SEZIONE: Tipografia ──────────────────────────────────────────────
    $wp_customize->add_section( 'ark_typography', [
        'title'    => __( 'Tipografia', 'arkimedia' ),
        'panel'    => 'ark_identity',
        'priority' => 20,
    ] );

    $google_fonts = array_combine( ark_google_fonts(), ark_google_fonts() );

    $wp_customize->add_setting( 'ark_font_heading', [
        'default'           => 'Inter',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'ark_font_heading', [
        'label'   => __( 'Font titoli', 'arkimedia' ),
        'section' => 'ark_typography',
        'type'    => 'select',
        'choices' => array_combine( array_keys( $google_fonts ), array_keys( $google_fonts ) ),
    ] );

    $wp_customize->add_setting( 'ark_font_body', [
        'default'           => 'Inter',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'ark_font_body', [
        'label'   => __( 'Font corpo', 'arkimedia' ),
        'section' => 'ark_typography',
        'type'    => 'select',
        'choices' => array_combine( array_keys( $google_fonts ), array_keys( $google_fonts ) ),
    ] );

    $wp_customize->add_setting( 'ark_font_size_base', [
        'default'           => '16',
        'sanitize_callback' => 'absint',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'ark_font_size_base', [
        'label'       => __( 'Dimensione testo base (px)', 'arkimedia' ),
        'section'     => 'ark_typography',
        'type'        => 'range',
        'input_attrs' => [ 'min' => 14, 'max' => 20, 'step' => 1, 'data-unit' => 'px' ],
    ] );

    $wp_customize->add_setting( 'ark_font_weight_heading', [
        'default'           => '700',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'ark_font_weight_heading', [
        'label'   => __( 'Peso font titoli', 'arkimedia' ),
        'section' => 'ark_typography',
        'type'    => 'select',
        'choices' => [
            '300' => __( 'Light (300)',     'arkimedia' ),
            '400' => __( 'Regular (400)',   'arkimedia' ),
            '500' => __( 'Medium (500)',    'arkimedia' ),
            '600' => __( 'SemiBold (600)', 'arkimedia' ),
            '700' => __( 'Bold (700)',      'arkimedia' ),
            '800' => __( 'ExtraBold (800)','arkimedia' ),
            '900' => __( 'Black (900)',     'arkimedia' ),
        ],
    ] );

    $wp_customize->add_setting( 'ark_line_height_body', [
        'default'           => '1.6',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'ark_line_height_body', [
        'label'       => __( 'Interlinea testo corpo', 'arkimedia' ),
        'section'     => 'ark_typography',
        'type'        => 'range',
        'input_attrs' => [ 'min' => '1.2', 'max' => '2.0', 'step' => '0.1', 'data-unit' => '' ],
    ] );

    // ════════════════════════════════════════════════════════════════════
    // SEZIONE: Splash Page
    // ════════════════════════════════════════════════════════════════════
    $wp_customize->add_section( 'ark_splash', [
        'title'    => __( 'Splash Page', 'arkimedia' ),
        'priority' => 30,
    ] );

    $splash_links = [
        'ark_splash_link'    => __( 'Link bandiera italiana', 'arkimedia' ),
        'ark_splash_link_en' => __( 'Link bandiera inglese', 'arkimedia' ),
        'ark_splash_link_es' => __( 'Link bandiera spagnola', 'arkimedia' ),
    ];
    foreach ( $splash_links as $setting => $label ) {
        $wp_customize->add_setting( $setting, [
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( $setting, [
            'label'       => $label,
            'description' => __( 'Se vuoto, usa la Home tradotta con Polylang.', 'arkimedia' ),
            'section'     => 'ark_splash',
            'type'        => 'url',
        ] );
    }

    $wp_customize->add_setting( 'ark_splash_bg', [
        'default'           => '#1a1a2e',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control(
        new WP_Customize_Color_Control( $wp_customize, 'ark_splash_bg', [
            'label'   => __( 'Colore sfondo splash', 'arkimedia' ),
            'section' => 'ark_splash',
        ] )
    );

    $wp_customize->add_setting( 'ark_splash_color', [
        'default'           => '#ffffff',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control(
        new WP_Customize_Color_Control( $wp_customize, 'ark_splash_color', [
            'label'   => __( 'Colore testo splash', 'arkimedia' ),
            'section' => 'ark_splash',
        ] )
    );

    // ════════════════════════════════════════════════════════════════════
    // SEZIONE: Contatti
    // ════════════════════════════════════════════════════════════════════
    // SEZIONE: Contatti
    // ════════════════════════════════════════════════════════════════════
    $wp_customize->add_section( 'ark_contact', [
        'title'    => __( 'Form Contatti', 'arkimedia' ),
        'priority' => 32,
    ] );

    $wp_customize->add_setting( 'ark_contact_email', [
        'default'           => get_option( 'admin_email' ),
        'sanitize_callback' => 'sanitize_email',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'ark_contact_email', [
        'label'       => __( 'Email destinatario', 'arkimedia' ),
        'description' => __( 'Email che riceve i messaggi del form contatti.', 'arkimedia' ),
        'section'     => 'ark_contact',
        'type'        => 'email',
    ] );

    // ════════════════════════════════════════════════════════════════════
    // SEZIONE: Footer
    // ════════════════════════════════════════════════════════════════════
    // SEZIONE: Footer
    // ════════════════════════════════════════════════════════════════════
    $wp_customize->add_section( 'ark_footer', [
        'title'    => __( 'Footer', 'arkimedia' ),
        'priority' => 35,
    ] );

    $wp_customize->add_setting( 'ark_footer_piva', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'ark_footer_piva', [
        'label'       => __( 'Partita IVA', 'arkimedia' ),
        'description' => __( 'Es. P.IVA 01234567890', 'arkimedia' ),
        'section'     => 'ark_footer',
        'type'        => 'text',
    ] );
}
add_action( 'customize_register', 'ark_customizer' );


// ── Preview in tempo reale (postMessage) ──────────────────────────────────────
function ark_customizer_preview_js(): void {
    wp_enqueue_script(
        'arkimedia-customizer-preview',
        ARK_URI . '/assets/js/customizer-preview.js',
        [ 'customize-preview' ],
        ARK_VERSION,
        true
    );
}
add_action( 'customize_preview_init', 'ark_customizer_preview_js' );

/**
 * Pannello Personalizza: mostra i numeri sugli slider del tema
 * (valore attuale accanto alla barra, minimo e massimo sotto).
 */
function ark_customizer_controls_js(): void {
    wp_enqueue_script(
        'arkimedia-customizer-controls',
        ARK_URI . '/assets/js/customizer-controls.js',
        [ 'customize-controls' ],
        ARK_VERSION,
        true
    );
    wp_add_inline_style( 'customize-controls', '
        .ark-range { display: grid; grid-template-columns: 1fr auto; align-items: center; column-gap: 10px; }
        .ark-range input[type=range] { width: 100%; margin: 0; }
        .ark-range__value { min-width: 3.2em; padding: 2px 6px; border: 1px solid #8c8f94; border-radius: 3px; background: #fff; font-weight: 600; text-align: center; font-variant-numeric: tabular-nums; }
        .ark-range__limits { display: flex; justify-content: space-between; margin-top: 2px; font-size: 11px; color: #646970; font-variant-numeric: tabular-nums; }
    ' );
}
add_action( 'customize_controls_enqueue_scripts', 'ark_customizer_controls_js' );

// ── Animazioni globali ────────────────────────────────────────────────────────
function ark_register_animations_customizer( WP_Customize_Manager $wp_customize ): void {

    $wp_customize->add_section( 'ark_animations', [
        'title'    => __( 'Animazioni', 'arkimedia' ),
        'priority' => 35,
    ] );

    $wp_customize->add_setting( 'ark_animations_enabled', [
        'default'           => true,
        'sanitize_callback' => 'rest_sanitize_boolean',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'ark_animations_enabled', [
        'label'   => __( 'Abilita animazioni on-scroll', 'arkimedia' ),
        'section' => 'ark_animations',
        'type'    => 'checkbox',
    ] );

    $wp_customize->add_setting( 'ark_parallax_enabled', [
        'default'           => true,
        'sanitize_callback' => 'rest_sanitize_boolean',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'ark_parallax_enabled', [
        'label'   => __( 'Abilita effetti parallax', 'arkimedia' ),
        'section' => 'ark_animations',
        'type'    => 'checkbox',
    ] );

    $wp_customize->add_setting( 'ark_lenis_enabled', [
        'default'           => true,
        'sanitize_callback' => 'rest_sanitize_boolean',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'ark_lenis_enabled', [
        'label'   => __( 'Abilita smooth scroll (Lenis)', 'arkimedia' ),
        'section' => 'ark_animations',
        'type'    => 'checkbox',
    ] );
}
add_action( 'customize_register', 'ark_register_animations_customizer' );
