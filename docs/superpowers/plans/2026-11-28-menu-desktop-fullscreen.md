# Menu hamburger fullscreen su desktop — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Opzione in Personalizza per usare su desktop il menu hamburger a tutto schermo, con impaginazione voci a sinistra + foto della pagina a destra; mobile invariato salvo l'animazione di apertura.

**Architecture:** Un solo overlay `#ark-menu-overlay` (già in `header.php`). PHP aggiunge una classe al `body`, la proporzione come variabile CSS e l'URL della foto su ogni link del menu; il CSS attiva l'impaginazione desktop solo con quella classe e da 1025px; `menu.js` gestisce apertura/chiusura GSAP, foto, sottomenu e lingue.

**Tech Stack:** PHP 8.1 / WordPress 7.1 Customizer, CSS custom properties, GSAP 3.12.5 (già caricato), Lenis.

**Spec:** `docs/superpowers/specs/2026-11-28-menu-desktop-fullscreen-design.md`

## Global Constraints

- Versione resta **2.2.0** (`style.css` non cambia).
- Default: `ark_menu_desktop = classic`, `ark_menu_split = 55` (range 40–70, passo 5).
- Impaginazione desktop solo con classe body **`ark-menu-desktop-hamburger`** e `min-width: 1025px`; 769–1024px con hamburger = impaginazione mobile; ≤768px invariato.
- Foto mancante → fondo `var(--color-accent)`. Nessuna scritta sulla foto.
- Sfondo menu: `var(--color-footer-bg)` (oggi #0a0a0a).
- `menu.js`: un solo `DOMContentLoaded`. Modifiche ai file con Python, mai `cat >>` / `sed` su JS/PHP.
- Colori solo `var(--color-*)`. CSS header nella sezione "HEADER" di `main.css`, menu nella sezione "Hamburger + Menu fullscreen".
- Non esiste una suite di test: i test sono script PHP CLI (PHP di Local, socket MySQL di Local) e script nel browser (Chrome DevTools) su `http://arkimediatest.local` con `?n=<casuale>` per saltare WP Fastest Cache.

## Review Focus

- **Pagina senza nessuna foto in tutto il menu** → pannello sempre rosso Accent, nessun errore. (Task 3, test `noImages`)
- **Menu più alto dello schermo** (molte voci o sottomenu aperto su 768px di altezza) → la colonna voci scorre, il fondo con lingue resta visibile. (Task 2, test `overflow`)
- **Finestra ridimensionata a menu aperto** sotto/sopra 1025px → il menu resta usabile e si chiude con Esc/X. (Task 3, test `resize`)
- **Lenis disattivato in Personalizza** (`ArkAnimations.lenis === false`) → apertura/chiusura senza errori. (Task 3, test `noLenis`)
- **Modalità Classico** → header e menu identici a prima a 1440 e 390px. (Task 2, confronto stili calcolati)

---

### Task 1: Impostazioni, classe body e dati delle foto (PHP)

**Files:**
- Create: `inc/menu-desktop.php`
- Modify: `functions.php` (lista `$ark_includes`: aggiungere `'/inc/menu-desktop.php'` dopo `'/inc/colors.php'`)
- Modify: `inc/customizer.php` (nuova sezione `ark_header` nel pannello `ark_identity`, priority 15)
- Modify: `header.php` (overlay `#ark-menu-overlay`: attributo `data-ark-current-img`)
- Modify: `assets/js/customizer-preview.js` (anteprima dal vivo della proporzione)

**Interfaces:**
- Produces:
  - `ark_menu_desktop_mode(): string` → `'classic'|'hamburger'`
  - `ark_menu_split(): int` → 40–70
  - `ark_menu_image_url( int $post_id ): string` → URL `large` dell'immagine in evidenza o `''`
  - body class `ark-menu-desktop-hamburger` (solo in modalità hamburger)
  - CSS `:root { --ark-menu-split: <n>%; }` in `wp_head`, `<style id="ark-menu-split">`
  - attributo `data-ark-img` su ogni `<a>` della location `primary` (stringa, vuota se nessuna foto)
  - attributo `data-ark-current-img` su `#ark-menu-overlay`
- Settings: `ark_menu_desktop` (select, `sanitize_key` + whitelist, transport `refresh`), `ark_menu_split` (range, `absint` + clamp 40–70, transport `postMessage`).

- [ ] **Step 1: Write the failing test** — script PHP CLI `scratchpad/test-menu-php.php` che carica `wp-load.php` e verifica:
  ```php
  set_theme_mod('ark_menu_desktop','hamburger'); set_theme_mod('ark_menu_split',60);
  assert( ark_menu_desktop_mode() === 'hamburger' );
  assert( ark_menu_split() === 60 );
  set_theme_mod('ark_menu_split',95); assert( ark_menu_split() === 70 );
  set_theme_mod('ark_menu_split',10); assert( ark_menu_split() === 40 );
  assert( ark_menu_image_url(80) !== '' );   // About ha la foto
  assert( ark_menu_image_url(247) === '' );  // OOH no
  remove_theme_mod('ark_menu_desktop'); assert( ark_menu_desktop_mode() === 'classic' );
  ```
  più un controllo HTTP (curl su `/test-2/?n=…` con modalità hamburger): body contiene `ark-menu-desktop-hamburger`, `--ark-menu-split:55%`, link About con `data-ark-img="…bilal-o…"`, link OOH con `data-ark-img=""`, overlay con `data-ark-current-img=""`.
- [ ] **Step 2: Run it** — `"$PHP" -d mysqli.default_socket="$SOCK" test-menu-php.php` → FAIL (`ark_menu_desktop_mode` non definita).
- [ ] **Step 3: Implement** le funzioni e i filtri in `inc/menu-desktop.php` (`body_class`, `wp_head` priorità 20, `nav_menu_link_attributes` con `$args->theme_location === 'primary'`, usando `$item->object_id` solo se `$item->type === 'post_type'`); sezione Customizer con etichette "Menu desktop" → "Classico (voci in alto)" / "Hamburger a tutto schermo", "Larghezza colonna voci (%)"; in `header.php` `data-ark-current-img="<?php echo esc_url( is_singular() ? ark_menu_image_url( get_queried_object_id() ) : '' ); ?>"`; in `customizer-preview.js` binding su `ark_menu_split` che aggiorna `#ark-menu-split`.
- [ ] **Step 4: Run it** → PASS. Lint: `"$PHP" -l` su tutti i file toccati. Rimettere le impostazioni a default.
- [ ] **Step 5: Commit** — `git add inc/menu-desktop.php inc/customizer.php functions.php header.php assets/js/customizer-preview.js && git commit -m "feat: menu desktop — impostazioni e dati foto"`

### Task 2: Impaginazione desktop (CSS)

**Files:**
- Modify: `assets/css/main.css` — sezione "Hamburger + Menu fullscreen" (media `min-width: 769px` ora nasconde hamburger/overlay per tutti) e sezione "HEADER" (media `max-width: 768px` per `#site-navigation`)
- Modify: `header.php` — dentro `.ark-menu__inner` dopo `.ark-menu__footer`: `<div class="ark-menu__langs" hidden></div>`; dopo `.ark-menu__inner`: `<div class="ark-menu__media" aria-hidden="true"></div>`

**Interfaces:**
- Consumes: classe body `ark-menu-desktop-hamburger`, `--ark-menu-split` (Task 1).
- Produces (per Task 3): `.ark-menu__media` (contenitore foto), `.ark-menu__photo` + `.is-visible` (livello foto), `.ark-menu__langs` (contenitore lingue in fondo), stati `.is-active` sul `li` di primo livello e sui link del sottomenu, `.ark-menu__list.is-hovering` (attenua le altre voci), `.menu-item-has-children.is-open` (già usato).

Regole (valori dall'anteprima approvata `_anteprima-menu.html`):
- `body:not(.ark-menu-desktop-hamburger)` → solo lì vale il `min-width: 769px` che nasconde hamburger e overlay.
- `body.ark-menu-desktop-hamburger` ≥769px → `#site-navigation { display:none !important }`, hamburger visibile.
- `@media (min-width:1025px)` con la classe → `.ark-menu` griglia `grid-template-columns: var(--ark-menu-split, 55%) 1fr`; `.ark-menu__inner` colonna sinistra (logo in alto 80px, lista centrata con `overflow-y:auto`, fondo con lingue + menu footer in flusso, non più `position:absolute`); voci `font-size: clamp(2.5rem, 4.6vw, 4.75rem)`, numero `counter(menu-counter, decimal-leading-zero)` 0.8125rem Accent solo sul primo livello; `.ark-menu__list.is-hovering > li > a { opacity:.3 }`, `li.is-active > a, li.is-open > a { opacity:1; color: var(--color-accent) }`; sottomenu rientrato sotto la voce (`max-height` animato, già esistente); `.ark-submenu-toggle` in linea dopo il testo; `.ark-menu__media` a tutta altezza con `background: var(--color-accent)`; `.ark-menu__photo` `position:absolute; inset:0; background-size:cover; opacity:0; transform:scale(1.06); transition: opacity .6s ease, transform 1.2s cubic-bezier(.2,.7,.2,1)`; `.is-visible` opacità 1 scala 1; X sopra la foto; voce lingue (`.pll-parent-menu-item`) nascosta dalla lista e `.ark-menu__langs` visibile.
- `.ark-menu__media` e `.ark-menu__langs` `display:none` fuori dal desktop hamburger.
- `.ark-menu::before` → `background: var(--color-footer-bg, #0a0a0a)`.

- [ ] **Step 1: Write the failing test** — script browser (navigate + evaluate) a 1440×900 su `/test-2/?n=…` con modalità hamburger, overlay con `.is-open`:
  `getComputedStyle(#site-navigation).display === 'none'`, hamburger `display !== 'none'`, `.ark-menu` `display === 'grid'`, larghezza `.ark-menu__inner` ≈ 0.55 × 1440 (±2px), `.ark-menu__media` altezza = 900, background `rgb(240, 0, 0)`, numero `::before` della prima voce `"01"`, voce Polylang `display:none`.
  Test `overflow`: a 1440×600 con Gallery `.is-open`, `.ark-menu__langs` interamente dentro la finestra e la lista con `scrollHeight > clientHeight`.
- [ ] **Step 2: Run it** → FAIL.
- [ ] **Step 3: Implement** le regole sopra e il markup in `header.php`.
- [ ] **Step 4: Run it** → PASS. Poi **confronto stili calcolati** (stesso script di misura usato per la pulizia header: stati top / sticky / hover / menu aperto) in modalità **Classico** a 1440 e 390px, prima/dopo: nessuna differenza tranne `::before` del menu (colore = stesso #0a0a0a). In modalità hamburger a 1024px: overlay con impaginazione mobile (niente griglia, `.ark-menu__media` nascosto).
- [ ] **Step 5: Commit** — `git add assets/css/main.css header.php && git commit -m "feat: menu desktop — impaginazione fullscreen"`

### Task 3: Comportamento e animazioni (JS)

**Files:**
- Modify: `assets/js/menu.js` (riscrittura della parte apertura/chiusura; un solo `DOMContentLoaded`)
- Modify: `assets/js/animations.js` (dopo `lenis = new Lenis(…)`: `window.arkLenis = lenis`)

**Interfaces:**
- Consumes: `data-ark-img`, `data-ark-current-img` (Task 1); classi/elementi del Task 2; `window.gsap`; `window.arkLenis` (può mancare).
- Produces: `openMenu()`, `closeMenu()` interne a `menu.js`; `isDesktopLayout(): boolean` = `document.body.classList.contains('ark-menu-desktop-hamburger') && matchMedia('(min-width: 1025px)').matches`.

Comportamento:
- Apertura (tutte le larghezze): classi/aria come oggi; `arkLenis?.stop()`; timeline GSAP — `.ark-menu::before` non è animabile da GSAP: spostare il cerchio su un elemento vero `<div class="ark-menu__bg">` (aggiunto in `header.php` come primo figlio dell'overlay, stessa regola CSS del `::before`, che va rimosso) — `clipPath` da `circle(0% at <centro hamburger>)` a `circle(150% at …)` 0.8s `power3.inOut`; voci di primo livello `yPercent 110 → 0`, 0.7s, stagger 0.07, da 0.45s; logo/fondo/X opacità 0→1 da 0.7s. Solo desktop: `.ark-menu__media` `clipPath inset(0 0 0 100%) → inset(0)` 0.8s da 0.35s. Centro del cerchio calcolato dalla posizione reale dell'hamburger (`getBoundingClientRect`).
- Chiusura: timeline inversa più rapida (≈0.6s), al termine rimuove `is-open`, `arkLenis?.start()`, focus sull'hamburger. Si chiude con X, Esc, clic su un link, clic fuori (comportamento attuale).
- `prefers-reduced-motion: reduce` → nessuna timeline, solo classi.
- Solo desktop: `mouseenter` su `li` di primo livello → `.is-active`, `.is-hovering` sulla lista, chiude gli altri sottomenu e apre il proprio (stesso codice del toggle attuale), mostra la foto `data-ark-img` del suo link; `mouseenter` sui link del sottomenu → foto della sottopagina e `.is-active`; `mouseleave` della lista → toglie stati e torna alla foto corrente (`data-ark-current-img`). Foto: un livello `.ark-menu__photo` per URL, creato alla prima richiesta, mostrato con `.is-visible`; URL vuoto = nessun livello visibile (resta il rosso).
- Lingue: all'avvio clona i link `.ark-menu__list .lang-item > a` (figli della voce Polylang) in `.ark-menu__langs` come `bandiera + codice` (codice dalla classe `lang-item-xx`), `.is-current` per `.current-lang`; toglie `hidden`.
- Mobile: comportamento invariato a parte la nuova animazione.

- [ ] **Step 1: Write the failing test** — script browser su `/test-2/?n=…` a 1440 modalità hamburger:
  clic hamburger → dopo 1.2s `.ark-menu.is-open`, `document.body.style.overflow === 'hidden'`; `mouseenter` su About → un `.ark-menu__photo.is-visible` con `backgroundImage` che contiene `bilal-o`; `mouseenter` su OOH → nessun `.is-visible`; `mouseenter` su Gallery → `li.is-open` e sottomenu `maxHeight` > 0; `.ark-menu__langs a` = 3 con un `.is-current`; tasto Esc → dopo 1s niente `is-open` e `document.activeElement.id === 'ark-hamburger'`.
  Test `noImages`: rimuovere a runtime tutti i `data-ark-img` e ripetere gli hover → nessuna eccezione in console, nessun `.is-visible`.
  Test `resize`: menu aperto, ridimensionare a 900px e poi Esc → menu chiuso, nessun errore.
  Test `noLenis`: `window.arkLenis = undefined` prima dell'apertura → apri/chiudi senza errori.
  Mobile (emulazione 390×844): clic hamburger → menu aperto con animazione (dopo 0.2s il `clipPath` di `.ark-menu__bg` non è ancora `150%`, dopo 1.2s sì), sottomenu con la freccia come oggi, X chiude.
- [ ] **Step 2: Run it** → FAIL.
- [ ] **Step 3: Implement** in `menu.js` e `animations.js` (+ `.ark-menu__bg` in `header.php`/`main.css`).
- [ ] **Step 4: Run it** → PASS; `list_console_messages` tipo error vuoto; conteggio `{`/`}` bilanciato in `menu.js` con Python.
- [ ] **Step 5: Commit** — `git add assets/js/menu.js assets/js/animations.js header.php assets/css/main.css && git commit -m "feat: menu desktop — foto, sottomenu, lingue e animazioni"`

### Task 4: Verifica finale e rilascio

**Files:**
- Delete: `_anteprima-menu.html`
- Modify: `CLAUDE.md` (struttura menu: nota sulla modalità hamburger desktop e su `window.arkLenis`)

- [ ] **Step 1:** Prova in Personalizza: cambiare "Menu desktop" e la larghezza colonna; l'anteprima di Personalizza aggiorna la proporzione dal vivo.
- [ ] **Step 2:** Rimettere `ark_menu_desktop` = classic in Local (il default resta Classico), svuotare la cache, controllare le pagine TEST, Maxi, Contatti a 1440 e 390 in Classico.
- [ ] **Step 3:** Commit e push, ricostruzione ZIP (comando del CLAUDE.md), verifica che lo ZIP non contenga `_anteprima-menu.html` né `docs/`… (`docs/` può restare: non è codice del tema; da confermare con l'utente se escluderlo).
  ```bash
  git add -A && git commit -m "feat: v2.2.0 — menu hamburger fullscreen anche su desktop" && git push origin main
  ```
