/**
 * Personalizza — numeri sugli slider del tema.
 * Ogni input range con data-unit mostra il valore attuale accanto alla barra
 * e il minimo/massimo sotto.
 *
 * @package Arkimedia
 */

( function() {

    function decorate( input ) {
        if ( input.dataset.arkRange ) return
        input.dataset.arkRange = '1'

        const unit   = input.dataset.unit || ''
        const format = ( v ) => v + unit

        const wrap  = document.createElement( 'div' )
        wrap.className = 'ark-range'
        input.parentNode.insertBefore( wrap, input )
        wrap.appendChild( input )

        const value = document.createElement( 'output' )
        value.className = 'ark-range__value'
        wrap.appendChild( value )

        const limits = document.createElement( 'div' )
        limits.className = 'ark-range__limits'
        limits.innerHTML = '<span></span><span></span>'
        limits.children[ 0 ].textContent = format( input.min )
        limits.children[ 1 ].textContent = format( input.max )
        wrap.parentNode.insertBefore( limits, wrap.nextSibling )

        const update = () => { value.textContent = format( input.value ) }
        input.addEventListener( 'input', update )
        input.addEventListener( 'change', update )
        update()
    }

    // I controlli compaiono quando si apre la loro sezione: decoriamo a quel punto
    function watch( control ) {
        control.deferred.embedded.done( function() {
            control.container[ 0 ].querySelectorAll( 'input[type="range"][data-unit]' ).forEach( decorate )
        } )
    }

    wp.customize.bind( 'ready', function() {
        wp.customize.control.each( watch )
        wp.customize.control.bind( 'add', watch )
    } )

} )()
