# Menu hamburger fullscreen anche su desktop — design

Data: 2026-11-28 · Tema Arkimedia · Rilascio: dentro la **2.2.0** (deciso dall'utente) · Approvato · Anteprima approvata: `_anteprima-menu.html` (usa e getta, non va nel tema né nel commit)

## Perché

Il proprietario del sito vuole poter usare su desktop il menu hamburger a tutto schermo al posto del menu orizzontale, con un'impaginazione pensata per schermi larghi: voci grandi a sinistra, foto della pagina a destra. Il mobile deve continuare a funzionare come oggi.

## Obiettivi

- Scelta in Personalizza: **Menu desktop → Classico / Hamburger**. Default **Classico**: senza toccare niente il sito resta identico.
- Con **Hamburger**, su desktop: niente voci in alto, compare l'hamburger e apre il menu fullscreen desktop (impaginazione B dell'anteprima).
- Proporzione colonne **regolabile** in Personalizza, default **55/45** (voci / foto).

## Non obiettivi

- Le altre personalizzazioni dell'header proposte prima (comportamento allo scroll, misure, colori voci, logo alternativo, bottone CTA): progetto separato, da riprendere dopo.
- Immagine scelta a mano per ogni voce di menu: si usa l'immagine in evidenza della pagina. Eventuale scelta manuale in futuro.
- Nessun cambio al menu desktop "Classico".

## Anti-obiettivi (sarebbe un fallimento anche se "funziona")

- Il mobile cambia aspetto o comportamento (a parte quanto segnato come scelta mia più sotto).
- Scatti di scorrimento con Lenis a menu aperto, o pagina che scorre sotto il menu.
- Buchi vuoti a destra quando una pagina non ha la foto (deve esserci il rosso Accent).

## Vincoli del progetto

- `menu.js` resta con un solo `DOMContentLoaded`; modifiche ai file con script Python, mai `cat >>` / `sed` su JS/PHP complessi.
- GSAP 3.12.5 è già caricato prima di `menu.js` (dipendenza `gsap`). Lenis è creato in `animations.js` in una variabile `let lenis` del file.
- Colori sempre dal tema (`var(--color-*)`), mai esadecimali fissi.
- CSS dell'header nella sezione unica "HEADER" di `main.css`; menu fullscreen nella sezione "Hamburger + Menu fullscreen".

## Approcci considerati

1. **Stesso overlay `#ark-menu-overlay` con impaginazione desktop via CSS** (scelto). Un solo markup per mobile e desktop: una classe sul `body` (`ark-menu-desktop-hamburger`) e una media query attivano la griglia desktop con la colonna foto. È meno codice e il menu resta uno solo da mantenere; il mobile non cambia perché le regole nuove valgono solo da 1025px in su.
2. **Secondo overlay solo per desktop.** Libertà totale di markup, ma il menu andrebbe stampato due volte (doppio `wp_nav_menu`), con due logiche JS da tenere allineate. Scartato.
3. **Menu disegnato in JS dai dati del menu.** Scartato: senza JS non c'è menu, e lo stesso vale per accessibilità e SEO.

## Il design

### Personalizza → Identità visiva → Header (sezione nuova)

| Impostazione | Tipo | Default | Note |
|---|---|---|---|
| `ark_menu_desktop` | select: `classic` / `hamburger` | `classic` | Etichette: "Classico (voci in alto)" / "Hamburger a tutto schermo" |
| `ark_menu_split` | range 40–70, passo 5 | 55 | "Larghezza colonna voci (%)"; la foto prende il resto. Anteprima dal vivo (postMessage) |

### Quando vale l'impaginazione desktop

- `ark_menu_desktop = hamburger` **e** larghezza ≥ **1025px**: hamburger visibile, `#site-navigation` nascosto, menu fullscreen desktop.
- Tra 769 e 1024px con "hamburger": hamburger e menu fullscreen **nell'impaginazione mobile di oggi** (la colonna foto non ci sta). *Scelta mia.*
- ≤ 768px: invariato.
- Con "classico": tutto come oggi.

### Impaginazione desktop (come nell'anteprima)

- Griglia a due colonne: voci `var(--ark-menu-split)%` · foto il resto, a **tutta altezza**.
- **Sinistra:** logo in alto (altezza header 80px), lista al centro verticale, in fondo lingue + menu footer (privacy · cookie).
- **Voci:** grandi (Poppins/font titoli, ~4.6vw, min 2.5rem, max 4.75rem), numero piccolo rosso accanto (01, 02… con contatore CSS, solo voci di primo livello).
- **Passaggio del mouse su una voce:** diventa Accent, le altre si attenuano (opacità 0.3); la foto cambia con dissolvenza e leggero zoom.
- **Sottomenu:** si apre **sotto la voce** al passaggio del mouse (e con la freccia, per tastiera); voci più piccole; passandoci sopra la foto diventa quella della sottopagina.
- **Destra:** immagine in evidenza della pagina; **se manca, fondo rosso `var(--color-accent)`**. Nessuna scritta sulla foto.
- **A menu appena aperto:** foto della pagina corrente (rosso se non ce l'ha).
- **Chiusura:** X in alto a destra sopra la foto, tasto Esc, clic su un link.

### Voce lingue (Polylang)

Nel menu principale c'è la voce bandiera di Polylang (`.pll-parent-menu-item` con figli `.lang-item`). Nel desktop fullscreen **non** sta tra le voci numerate: le lingue vanno in fondo a sinistra come "bandiera + IT / EN / ES", lingua corrente evidenziata. Le prendo dagli stessi link del menu (nessuna dipendenza nuova da Polylang). Su mobile resta com'è. *Scelta mia.*

### Animazioni (GSAP)

- Apertura: cerchio che si allarga dall'hamburger (`clip-path`), pannello foto che entra da destra, voci che salgono una alla volta, logo/fondo/X in dissolvenza.
- Chiusura: inverso, più rapida.
- Con `prefers-reduced-motion: reduce`: apertura/chiusura senza animazioni.
- **Mobile:** oggi l'animazione a cerchio è scritta nel CSS ma non parte (il menu compare di colpo). Le applico la stessa apertura a cerchio + voci in sequenza, impaginazione invariata. Confermato dall'utente.

### Comportamento comune (mobile e desktop)

- Esc chiude; alla chiusura il focus torna all'hamburger; `aria-expanded` / `aria-hidden` aggiornati.
- A menu aperto lo scorrimento della pagina è fermo: `lenis.stop()` / `lenis.start()` (se Lenis è attivo), oltre a `overflow: hidden`.
- Clic su un link: chiude il menu e naviga.

### Dati per le foto

- Filtro `nav_menu_link_attributes` (solo location `primary`): per voci che puntano a pagine/articoli aggiunge `data-ark-img="<url immagine in evidenza, misura large>"` (vuoto se manca).
- La pagina corrente: `data-ark-current-img` sull'overlay.
- Le immagini si caricano all'apertura del menu (non al caricamento della pagina) e restano in memoria.

### Colore di fondo del menu

Oggi è `#0a0a0a` fisso. Diventa `var(--color-footer-bg)` (stesso valore attuale, #0a0a0a): così segue il tema. *Scelta mia.*

## Cosa resta al costruttore

- Nomi esatti di classi/variabili CSS, struttura del filtro PHP, organizzazione del codice JS dentro `menu.js` (un solo `DOMContentLoaded`).
- Come rendere Lenis raggiungibile da `menu.js` (es. `window.arkLenis = lenis` in `animations.js`).
- Prove: Local, pagine TEST e Maxi, 1440 / 1024 / 390px, entrambe le modalità, Personalizza con anteprima dal vivo della proporzione; nessun errore in console; confronto mobile prima/dopo come per la pulizia dell'header.
