/**
 * Menu — Arkimedia Theme
 *
 * Menu hamburger a tutto schermo (mobile, e desktop con "Hamburger" in Personalizza).
 * Su desktop (≥1025px, body.ark-menu-desktop-hamburger): voci a sinistra, foto della
 * pagina a destra (data-ark-img sui link; nessuna foto → resta il rosso Accent).
 */

document.addEventListener( 'DOMContentLoaded', function() {

    const hamburger = document.getElementById( 'ark-hamburger' )
    const overlay   = document.getElementById( 'ark-menu-overlay' )
    const close     = document.getElementById( 'ark-menu-close' )
    if ( ! overlay ) return

    const list   = overlay.querySelector( '.ark-menu__list' )
    const media  = overlay.querySelector( '.ark-menu__media' )
    const langs  = overlay.querySelector( '.ark-menu__langs' )
    const bg     = overlay.querySelector( '.ark-menu__bg' )
    const gsap   = window.gsap
    const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' )

    const isDesktopLayout = () =>
        document.body.classList.contains( 'ark-menu-desktop-hamburger' ) &&
        window.matchMedia( '(min-width: 1025px)' ).matches

    // ── Sottomenu (freccia; su desktop anche al passaggio del mouse) ──────
    function setSubmenu( item, open ) {
        const submenu = item.querySelector( '.sub-menu' )
        const toggle  = item.querySelector( '.ark-submenu-toggle' )
        item.classList.toggle( 'is-open', open )
        if ( submenu ) submenu.style.maxHeight = open ? submenu.scrollHeight + 'px' : '0'
        if ( toggle ) {
            toggle.innerHTML = open ? '‹' : '›'
            toggle.setAttribute( 'aria-expanded', String( open ) )
        }
    }

    function openOnly( item ) {
        overlay.querySelectorAll( '.ark-menu__list .menu-item-has-children.is-open' ).forEach( function( el ) {
            if ( el !== item ) setSubmenu( el, false )
        })
        if ( item && item.classList.contains( 'menu-item-has-children' ) ) setSubmenu( item, true )
    }

    overlay.querySelectorAll( '.ark-menu__list .menu-item-has-children' ).forEach( function( item ) {
        if ( ! item.querySelector( '.sub-menu' ) ) return

        const toggle = document.createElement( 'button' )
        toggle.className = 'ark-submenu-toggle'
        toggle.innerHTML = '›'
        toggle.type      = 'button'
        toggle.setAttribute( 'aria-expanded', 'false' )
        item.appendChild( toggle )

        toggle.addEventListener( 'click', function( e ) {
            e.preventDefault()
            e.stopPropagation()
            if ( item.classList.contains( 'is-open' ) ) setSubmenu( item, false )
            else openOnly( item )
        })
    })

    // ── Foto (solo desktop): un livello per immagine, dissolvenza ─────────
    const layers = {}
    function showPhoto( url ) {
        if ( ! media ) return
        Object.values( layers ).forEach( function( l ) { l.classList.remove( 'is-visible' ) } )
        if ( ! url ) return
        if ( ! layers[ url ] ) {
            const layer = document.createElement( 'div' )
            layer.className = 'ark-menu__photo'
            layer.style.backgroundImage = 'url("' + url.replace( /"/g, '%22' ) + '")'
            media.appendChild( layer )
            layers[ url ] = layer
            void layer.offsetWidth   // parte da opacità 0 per la dissolvenza
        }
        layers[ url ].classList.add( 'is-visible' )
    }

    const linkImg    = ( a ) => ( a && a.dataset.arkImg ) || ''
    const currentImg = () => overlay.dataset.arkCurrentImg || ''

    function resetHover() {
        if ( ! list ) return
        list.classList.remove( 'is-hovering' )
        list.querySelectorAll( '.is-active' ).forEach( function( el ) { el.classList.remove( 'is-active' ) } )
    }

    if ( list ) {
        list.querySelectorAll( ':scope > li' ).forEach( function( item ) {
            item.addEventListener( 'mouseenter', function() {
                if ( ! isDesktopLayout() ) return
                resetHover()
                list.classList.add( 'is-hovering' )
                item.classList.add( 'is-active' )
                openOnly( item )
                showPhoto( linkImg( item.querySelector( ':scope > a' ) ) )
            })
        })

        list.querySelectorAll( '.sub-menu a' ).forEach( function( a ) {
            a.addEventListener( 'mouseenter', function() {
                if ( ! isDesktopLayout() ) return
                list.querySelectorAll( '.sub-menu a.is-active' ).forEach( function( x ) { x.classList.remove( 'is-active' ) } )
                a.classList.add( 'is-active' )
                showPhoto( linkImg( a ) )
            })
        })

        list.addEventListener( 'mouseleave', function() {
            if ( ! isDesktopLayout() ) return
            resetHover()
            openOnly( null )
            showPhoto( currentImg() )
        })
    }

    // ── Lingue (Polylang): dai link della voce bandiera del menu ──────────
    const languages = list ? Array.from( list.querySelectorAll( '.pll-parent-menu-item .lang-item > a' ) ).map( function( a ) {
        const li = a.parentElement
        return {
            href:    a.href,
            flag:    a.querySelector( 'img' ),
            code:    ( ( li.className.match( /\blang-item-([a-z]{2,3})\b/ ) || [] )[ 1 ] || '' ).toUpperCase(),
            current: li.classList.contains( 'current-lang' ),
        }
    }) : []

    function langLink( lang, tag ) {
        const el = document.createElement( tag || 'a' )
        if ( ! tag ) {
            el.href = lang.href
            el.setAttribute( 'hreflang', lang.code.toLowerCase() )
            if ( lang.current ) {
                el.classList.add( 'is-current' )
                el.setAttribute( 'aria-current', 'true' )
            }
        }
        if ( lang.flag ) {
            const img = lang.flag.cloneNode( true )
            img.alt = ''
            el.appendChild( img )
        }
        el.appendChild( document.createTextNode( lang.code ) )
        return el
    }

    // In fondo al menu aperto (desktop)
    if ( langs ) languages.forEach( function( lang ) { langs.appendChild( langLink( lang ) ) } )

    // Nell'header accanto all'hamburger: estese su desktop, a cascata su tablet/mobile
    const headerLangs  = document.getElementById( 'ark-header-langs' )
    const headerToggle = headerLangs ? headerLangs.querySelector( '.ark-header-langs__toggle' ) : null
    const headerList   = headerLangs ? headerLangs.querySelector( '.ark-header-langs__list' ) : null

    function setHeaderLangs( open ) {
        if ( ! headerLangs ) return
        headerLangs.classList.toggle( 'is-open', open )
        if ( headerToggle ) headerToggle.setAttribute( 'aria-expanded', String( open ) )
    }

    if ( headerLangs && headerToggle && headerList && languages.length ) {
        const current = languages.find( function( l ) { return l.current } ) || languages[ 0 ]
        headerToggle.appendChild( langLink( current, 'span' ) )
        const caret = document.createElement( 'span' )
        caret.className = 'ark-header-langs__caret'
        caret.setAttribute( 'aria-hidden', 'true' )
        headerToggle.appendChild( caret )
        languages.forEach( function( lang ) { headerList.appendChild( langLink( lang ) ) } )
        headerLangs.hidden = false

        headerToggle.addEventListener( 'click', function( e ) {
            e.stopPropagation()
            setHeaderLangs( ! headerLangs.classList.contains( 'is-open' ) )
        })
        document.addEventListener( 'click', function( e ) {
            if ( ! headerLangs.contains( e.target ) ) setHeaderLangs( false )
        })
    }

    // ── Apertura / chiusura ───────────────────────────────────────────────
    const fadeEls = () => overlay.querySelectorAll( '.ark-menu__logo, .ark-menu__footer, .ark-menu__langs, .ark-menu__close' )
    const voci    = () => overlay.querySelectorAll( '.ark-menu__list > li > a' )
    let timeline  = null

    function circle( size ) {
        const r = hamburger ? hamburger.getBoundingClientRect() : { left: window.innerWidth - 44, top: 0, width: 44, height: 44 }
        return 'circle(' + size + ' at ' + Math.round( r.left + r.width / 2 ) + 'px ' + Math.round( r.top + r.height / 2 ) + 'px)'
    }

    function openMenu() {
        setHeaderLangs( false )
        overlay.classList.add( 'is-open' )
        overlay.setAttribute( 'aria-hidden', 'false' )
        if ( hamburger ) hamburger.setAttribute( 'aria-expanded', 'true' )
        document.body.style.overflow = 'hidden'
        if ( window.arkLenis ) window.arkLenis.stop()
        if ( isDesktopLayout() ) showPhoto( currentImg() )

        if ( timeline ) timeline.kill()
        timeline = null
        if ( ! gsap || reduce.matches ) return

        timeline = gsap.timeline()
        if ( bg ) timeline.fromTo( bg, { clipPath: circle( '0%' ) }, { clipPath: circle( '150%' ), duration: 0.8, ease: 'power3.inOut' }, 0 )
        if ( media && isDesktopLayout() ) {
            timeline.fromTo( media, { clipPath: 'inset(0 0 0 100%)' }, { clipPath: 'inset(0 0 0 0%)', duration: 0.8, ease: 'power3.out' }, 0.35 )
        }
        timeline.fromTo( voci(), { yPercent: 110, opacity: 1 }, { yPercent: 0, duration: 0.7, ease: 'power3.out', stagger: 0.07 }, 0.45 )
        timeline.fromTo( fadeEls(), { opacity: 0 }, { opacity: 1, duration: 0.5 }, 0.7 )
    }

    function finishClose() {
        overlay.classList.remove( 'is-open' )
        overlay.setAttribute( 'aria-hidden', 'true' )
        document.body.style.overflow = ''
        if ( window.arkLenis ) window.arkLenis.start()
        resetHover()
        openOnly( null )
        if ( gsap ) gsap.set( [ bg, media, ...voci(), ...fadeEls() ].filter( Boolean ), { clearProps: 'all' } )
    }

    function closeMenu() {
        if ( ! overlay.classList.contains( 'is-open' ) ) return
        if ( hamburger ) {
            hamburger.setAttribute( 'aria-expanded', 'false' )
            hamburger.focus()
        }
        if ( timeline ) timeline.kill()
        timeline = null
        if ( ! gsap || reduce.matches ) { finishClose(); return }

        timeline = gsap.timeline( { onComplete: finishClose } )
        timeline.to( [ ...voci(), ...fadeEls() ], { opacity: 0, duration: 0.25 }, 0 )
        if ( media && isDesktopLayout() ) timeline.to( media, { clipPath: 'inset(0 0 0 100%)', duration: 0.5, ease: 'power3.in' }, 0 )
        if ( bg ) timeline.to( bg, { clipPath: circle( '0%' ), duration: 0.6, ease: 'power3.inOut' }, 0.15 )
    }

    if ( hamburger ) hamburger.addEventListener( 'click', openMenu )
    if ( close ) close.addEventListener( 'click', closeMenu )

    // Chiudi cliccando fuori, con Esc o scegliendo una voce
    overlay.addEventListener( 'click', function( e ) {
        if ( e.target === overlay ) closeMenu()
        else if ( e.target.closest( '.ark-menu__inner a[href]' ) ) closeMenu()
    })

    document.addEventListener( 'keydown', function( e ) {
        if ( 'Escape' !== e.key ) return
        if ( headerLangs && headerLangs.classList.contains( 'is-open' ) ) {
            setHeaderLangs( false )
            if ( headerToggle ) headerToggle.focus()
        }
        if ( overlay.classList.contains( 'is-open' ) ) closeMenu()
    })

})
