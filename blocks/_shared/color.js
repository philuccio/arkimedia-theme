/**
 * Selettore colore condiviso dai blocchi Arkimedia.
 *
 * Sopra: i pallini con i colori di Personalizza → Colori. Un pallino salva
 * `var(--color-<slug>)`, quindi il blocco resta collegato al colore del tema.
 * Sotto: il selettore libero di sempre (salva il valore esatto).
 *
 * Stesse props di ColorPicker, così basta cambiare l'import:
 * import { ArkColorPicker as ColorPicker } from '../_shared/color'
 */
import { ColorPicker, Button, Tooltip } from '@wordpress/components'
import { registerBlockVariation } from '@wordpress/blocks'

const VAR_RE = /^var\(\s*--color-([a-z0-9-]+)\s*\)$/

export const getPalette = () => ( Array.isArray( window.arkPalette ) ? window.arkPalette : [] )

export const colorVar = ( slug ) => `var(--color-${ slug })`

/** Slug del colore collegato, o null se il valore è un colore libero. */
export const linkedSlug = ( value ) => {
    const m = typeof value === 'string' ? value.trim().match( VAR_RE ) : null
    return m ? m[ 1 ] : null
}

/** Valore esadecimale da mostrare (risolve i colori collegati). */
export const resolveColor = ( value ) => {
    const slug = linkedSlug( value )
    if ( ! slug ) return value
    const item = getPalette().find( ( c ) => c.slug === slug )
    return item ? item.color : value
}

const swatchStyle = ( color, active ) => ( {
    width:        26,
    height:       26,
    minWidth:     26,
    padding:      0,
    borderRadius: '50%',
    background:   color,
    border:       '1px solid rgba(0,0,0,0.2)',
    boxShadow:    active ? '0 0 0 2px #fff, 0 0 0 4px var(--wp-admin-theme-color, #3858e9)' : 'none',
} )

export function ArkColorPicker( { color, onChange, ...rest } ) {
    const palette = getPalette()
    const active  = linkedSlug( color )
    const current = palette.find( ( c ) => c.slug === active )

    return (
        <div className="ark-color-picker">
            { palette.length > 0 && (
                <div style={ { display: 'flex', flexWrap: 'wrap', gap: 8, margin: '0 0 8px' } }>
                    { palette.map( ( c ) => (
                        <Tooltip key={ c.slug } text={ c.name }>
                            <Button
                                aria-label={ c.name }
                                aria-pressed={ active === c.slug }
                                style={ swatchStyle( c.color, active === c.slug ) }
                                onClick={ () => onChange( colorVar( c.slug ) ) }
                            />
                        </Tooltip>
                    ) ) }
                </div>
            ) }
            { current && (
                <p style={ { fontSize: 11, margin: '0 0 8px', color: '#757575' } }>
                    Collegato a: <strong>{ current.name }</strong> — cambia con Personalizza → Colori
                </p>
            ) }
            <ColorPicker color={ resolveColor( color ) } onChange={ onChange } { ...rest } />
        </div>
    )
}

/**
 * Colori di partenza per i blocchi nuovi (es. bottone sull'accent).
 * Usa una variante predefinita: vale per i blocchi inseriti da ora in poi,
 * quelli già nelle pagine non cambiano.
 */
export function registerColorDefaults( blockName, attributes ) {
    registerBlockVariation( blockName, {
        name:       'ark-default-colors',
        isDefault:  true,
        scope:      [ 'inserter' ],
        attributes,
    } )
}
