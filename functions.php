<?php
/**
 * Funzioni e definizioni del tema Arkimedia.
 *
 * @package Arkimedia
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// ── Costanti ──────────────────────────────────────────────────────────────────
define( 'ARK_VERSION',  wp_get_theme()->get( 'Version' ) );
define( 'ARK_DIR',      get_template_directory() );
define( 'ARK_URI',      get_template_directory_uri() );

// ── Theme Setup ───────────────────────────────────────────────────────────────
function ark_setup(): void {

    load_theme_textdomain( 'arkimedia', ARK_DIR . '/languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    // Logo libero nelle proporzioni: niente ritaglio obbligatorio (serve anche per gli SVG).
    add_theme_support( 'custom-logo', [
        'width'       => 400,
        'height'      => 110,
        'flex-width'  => true,
        'flex-height' => true,
    ] );
    add_theme_support( 'html5', [
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ] );
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'align-wide' );

    register_nav_menus( [
        'primary' => __( 'Menu principale', 'arkimedia' ),
        'footer'  => __( 'Menu footer', 'arkimedia' ),
    ] );

    add_image_size( 'arkimedia-hero',  1920, 1080, true );
    add_image_size( 'arkimedia-card',   800,  600, true );
    add_image_size( 'arkimedia-thumb',  400,  300, true );
}
add_action( 'after_setup_theme', 'ark_setup' );

// ── Enqueue Assets ────────────────────────────────────────────────────────────
function ark_enqueue_assets(): void {

    // CSS principale
    wp_enqueue_style(
        'arkimedia-style',
        ARK_URI . '/assets/css/main.css',
        [],
        ARK_VERSION
    );

    wp_enqueue_style(
        'arkimedia-responsive',
        ARK_URI . '/assets/css/responsive.css',
        [ 'arkimedia-style' ],
        ARK_VERSION
    );

    // Lenis (smooth scroll)
    wp_enqueue_style(
        'lenis-css',
        'https://unpkg.com/lenis@1.3.23/dist/lenis.css',
        [],
        '1.3.23'
    );

    // GSAP
    wp_enqueue_script(
        'gsap',
        'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js',
        [],
        '3.12.5',
        true
    );
    wp_enqueue_script(
        'gsap-scrolltrigger',
        'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js',
        [ 'gsap' ],
        '3.12.5',
        true
    );

    // Lenis JS
    wp_enqueue_script(
        'lenis-js',
        'https://unpkg.com/lenis@1.3.23/dist/lenis.min.js',
        [],
        '1.3.23',
        true
    );

    // Swiper — caricato da ark_enqueue_slider_assets() quando uno slider viene mostrato
    wp_register_style(
        'swiper-css',
        'https://cdn.jsdelivr.net/npm/swiper@11.1.15/swiper-bundle.min.css',
        [],
        '11.1.15'
    );
    wp_register_script(
        'swiper-js',
        'https://cdn.jsdelivr.net/npm/swiper@11.1.15/swiper-bundle.min.js',
        [],
        '11.1.15',
        true
    );
    wp_register_script(
        'arkimedia-slider',
        ARK_URI . '/assets/js/slider.js',
        [ 'swiper-js' ],
        ARK_VERSION,
        true
    );

    // Nel contenuto diretto il CSS arriva già nell'head
    if ( has_block( 'arkimedia/slider' ) ) {
        ark_enqueue_slider_assets();
    }

    // Animazioni GSAP
    wp_enqueue_script(
        'arkimedia-animations',
        ARK_URI . '/assets/js/animations.js',
        [ 'gsap', 'gsap-scrolltrigger', 'lenis-js' ],
        ARK_VERSION,
        true
    );

    // Script principale
    wp_enqueue_script(
        'arkimedia-main',
        ARK_URI . '/assets/js/main.js',
        [ 'arkimedia-animations' ],
        ARK_VERSION,
        true
    );

    // Passa dati PHP → JS
    wp_localize_script( 'arkimedia-main', 'Arkimedia', [
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'arkimedia_nonce' ),
        'homeUrl' => home_url(),
    ] );
}
add_action( 'wp_enqueue_scripts', 'ark_enqueue_assets' );

// ── Helper: carica Swiper quando uno slider viene mostrato ───────────────────
function ark_enqueue_slider_assets(): void {
    wp_enqueue_style( 'swiper-css' );
    wp_enqueue_script( 'arkimedia-slider' );
}

// ── Widget Areas ──────────────────────────────────────────────────────────────
function ark_widgets_init(): void {
    register_sidebar( [
        'name'          => __( 'Sidebar principale', 'arkimedia' ),
        'id'            => 'sidebar-1',
        'description'   => __( 'Aggiungi widget alla sidebar.', 'arkimedia' ),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h2 class="widget-title">',
        'after_title'   => '</h2>',
    ] );

    register_sidebar( [
        'name'          => __( 'Footer', 'arkimedia' ),
        'id'            => 'footer-1',
        'description'   => __( 'Aggiungi widget al footer.', 'arkimedia' ),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h2 class="widget-title">',
        'after_title'   => '</h2>',
    ] );
}
add_action( 'widgets_init', 'ark_widgets_init' );

// ── Include moduli ────────────────────────────────────────────────────────────
$ark_includes = [
    '/inc/cpt-slider.php',
    '/inc/meta-slide.php',
    '/inc/slider-query.php',
    '/inc/shortcodes.php',
    '/inc/cpt-portfolio.php',
    '/inc/meta-portfolio.php',
    '/inc/colors.php',
    '/inc/menu-desktop.php',
    '/inc/svg-support.php',
    '/inc/customizer.php',
    '/inc/custom-css.php',
    '/inc/contact-form.php',
    '/inc/gallery-api.php',
    '/inc/attachment-location.php',
    '/inc/marquee.php',
    '/inc/demo-importer.php',
];

foreach ( $ark_includes as $file ) {
    $path = ARK_DIR . $file;
    if ( file_exists( $path ) ) {
        require_once $path;
    }
}

// ── Blocchi Gutenberg custom ──────────────────────────────────────────────────
function ark_register_blocks(): void {
    wp_register_style( 'ark-marquee', ARK_URI . '/assets/css/marquee.css', [], ARK_VERSION );
    wp_register_script( 'ark-marquee', ARK_URI . '/assets/js/marquee.js', [], ARK_VERSION, true );

    register_block_type( ARK_DIR . '/blocks/hero' );
    register_block_type( ARK_DIR . '/blocks/services' );
    register_block_type( ARK_DIR . '/blocks/services-home' );
    register_block_type( ARK_DIR . '/blocks/clients' );
    register_block_type( ARK_DIR . '/blocks/gallery-cta' );
    register_block_type( ARK_DIR . '/blocks/slider' );
    register_block_type( ARK_DIR . '/blocks/container' );
    register_block_type( ARK_DIR . '/blocks/contact' );
    register_block_type( ARK_DIR . '/blocks/testata' );
    register_block_type( ARK_DIR . '/blocks/map' );
    register_block_type( ARK_DIR . '/blocks/gallery' );
    register_block_type( ARK_DIR . '/blocks/portfolio-meta' );
    register_block_type( ARK_DIR . '/blocks/ark-text' );
    register_block_type( ARK_DIR . '/blocks/ark-image' );
    register_block_type( ARK_DIR . '/blocks/row' );
    register_block_type( ARK_DIR . '/blocks/card' );
    register_block_type( ARK_DIR . '/blocks/cta' );
    register_block_type( ARK_DIR . '/blocks/marquee' );
    register_block_type( ARK_DIR . '/blocks/case-history' );
}
add_action( 'init', 'ark_register_blocks' );

// ── Link bandiere splash page ───────────────────────────────────────────────
// URL dal Customizer; se vuoto, Home tradotta con Polylang (se pubblicata).
function ark_splash_lang_url( string $lang ): string {
    $custom = get_theme_mod( 'it' === $lang ? 'ark_splash_link' : "ark_splash_link_{$lang}", '' );
    if ( $custom ) return $custom;

    return ark_lang_home_url( $lang );
}

// ── Home di una lingua ───────────────────────────────────────────────────────
// Traduzione Polylang della pagina con slug `home`, solo se pubblicata.
// Senza $lang usa la lingua corrente. '' se la lingua non ha ancora la sua home.
function ark_lang_home_url( string $lang = '' ): string {
    $home = get_page_by_path( 'home' );
    if ( ! $home ) return '';

    if ( function_exists( 'pll_get_post' ) ) {
        if ( '' === $lang ) $lang = (string) pll_current_language();
        $page_id = '' === $lang ? $home->ID : pll_get_post( $home->ID, $lang );
    } else {
        $page_id = ( '' === $lang || 'it' === $lang ) ? $home->ID : 0;
    }

    return $page_id && 'publish' === get_post_status( $page_id ) ? get_permalink( $page_id ) : '';
}

// ── Link del logo ────────────────────────────────────────────────────────────
// Home della lingua corrente; se manca, home della lingua principale.
function ark_logo_url(): string {
    $url = ark_lang_home_url();
    if ( ! $url && function_exists( 'pll_default_language' ) ) {
        $url = ark_lang_home_url( (string) pll_default_language() );
    }
    return $url ?: home_url( '/home/' );
}

// ── Selettore lingua Polylang: mai verso la splash START ─────────────────────
// Quando una pagina non è tradotta, Polylang manda alla pagina iniziale della
// lingua (la START tradotta). Qui la sostituiamo con la Home di quella lingua.
// Se la lingua non ha ancora la sua Home, il link resta quello di Polylang.
function ark_switcher_skip_splash( $url, $slug ) {
    if ( ! function_exists( 'pll_get_post' ) ) return $url;

    // Polylang 3.9+: URL vuoto = pagina senza traduzione; dopo il filtro
    // Polylang ripiegherebbe sulla pagina iniziale della lingua (la splash).
    if ( empty( $url ) ) return ark_lang_home_url( $slug ) ?: $url;

    $normalize = static fn( $u ) => untrailingslashit( preg_replace( '#^https?://#', '', (string) $u ) );
    $target    = $normalize( $url );

    $splash = [];
    if ( function_exists( 'pll_home_url' ) ) $splash[] = $normalize( pll_home_url( $slug ) );
    $front_id = (int) get_option( 'page_on_front' );
    if ( $front_id ) {
        $front_tr = pll_get_post( $front_id, $slug );
        if ( $front_tr ) $splash[] = $normalize( get_permalink( $front_tr ) );
    }

    if ( ! in_array( $target, $splash, true ) ) return $url;

    $home = ark_lang_home_url( $slug );
    return $home ?: $url;
}
add_filter( 'pll_the_language_link', 'ark_switcher_skip_splash', 10, 2 );

// ── Splash START: solo sulla pagina `start` e sulle sue traduzioni ───────────
// front-page.php disegna la splash. WordPress lo userebbe per qualunque pagina
// scelta come iniziale (Impostazioni → Lettura): se la pagina iniziale non è
// START (es. la homepage), si usa il template normale della pagina.
function ark_is_splash_page( int $page_id = 0 ): bool {
    $page_id = $page_id ?: (int) get_queried_object_id();
    if ( ! $page_id || 'page' !== get_post_type( $page_id ) ) return false;

    $start = get_page_by_path( 'start' );
    if ( ! $start ) return false;
    if ( $page_id === (int) $start->ID ) return true;

    if ( function_exists( 'pll_get_post_translations' ) ) {
        $translations = array_map( 'intval', (array) pll_get_post_translations( $start->ID ) );
        return in_array( $page_id, $translations, true );
    }
    return false;
}

// Pagina iniziale diversa da START → niente front-page.php (si passa a page.php
// o al template scelto per la pagina).
add_filter( 'frontpage_template', static fn( $template ) => ark_is_splash_page() ? $template : '' );

// START aperta da un indirizzo che non è la pagina iniziale → splash comunque.
add_filter( 'template_include', static function ( $template ) {
    if ( is_page() && ! is_front_page() && ark_is_splash_page() ) {
        $splash = locate_template( 'front-page.php' );
        if ( $splash ) return $splash;
    }
    return $template;
} );

// ── Enqueue assets splash page ────────────────────────────────────────────────
function ark_enqueue_splash_assets(): void {
    if ( ! ark_is_splash_page() ) return;

    wp_enqueue_script(
        'arkimedia-splash',
        ARK_URI . '/assets/js/splash.js',
        [ 'gsap' ],
        ARK_VERSION,
        true
    );
}
add_action( 'wp_enqueue_scripts', 'ark_enqueue_splash_assets' );

// ── Categoria blocchi Arkimedia ───────────────────────────────────────────────
function ark_register_block_category( array $categories ): array {
    return array_merge(
        [
            [
                'slug'  => 'arkimedia',
                'title' => __( 'Arkimedia', 'arkimedia' ),
                'icon'  => 'layout',
            ],
        ],
        $categories
    );
}
add_filter( 'block_categories_all', 'ark_register_block_category' );

// ── Enqueue menu hamburger ────────────────────────────────────────────────────
function ark_enqueue_menu_assets(): void {
    wp_enqueue_script(
        'arkimedia-menu',
        ARK_URI . '/assets/js/menu.js',
        [ 'gsap' ],
        ARK_VERSION,
        true
    );
}
add_action( 'wp_enqueue_scripts', 'ark_enqueue_menu_assets' );

// ── Enqueue contact form JS ───────────────────────────────────────────────────
function ark_enqueue_contact_assets(): void {
    if ( ! has_block( 'arkimedia/contact' ) ) return;

    wp_enqueue_script(
        'arkimedia-contact',
        ARK_URI . '/assets/js/contact.js',
        [ 'gsap' ],
        ARK_VERSION,
        true
    );
}
add_action( 'wp_enqueue_scripts', 'ark_enqueue_contact_assets' );

// ── Enqueue Fancybox ──────────────────────────────────────────────────────────
function ark_enqueue_fancybox(): void {
    wp_enqueue_style(
        'fancybox-css',
        'https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css',
        [],
        '5.0'
    );
    wp_enqueue_script(
        'fancybox-js',
        'https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js',
        [],
        '5.0',
        true
    );
}
add_action( 'wp_enqueue_scripts', 'ark_enqueue_fancybox' );

// ── Passa impostazioni animazioni al JS ───────────────────────────────────────
function ark_localize_animations(): void {
    wp_localize_script( 'arkimedia-animations', 'ArkAnimations', [
        'enabled'  => (bool) get_theme_mod( 'ark_animations_enabled', true ),
        'parallax' => (bool) get_theme_mod( 'ark_parallax_enabled',   true ),
        'lenis'    => (bool) get_theme_mod( 'ark_lenis_enabled',       true ),
    ]);
}
add_action( 'wp_enqueue_scripts', 'ark_localize_animations', 20 );
