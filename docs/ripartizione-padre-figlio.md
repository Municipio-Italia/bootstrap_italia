# Ripartizione padre/figlio

Decisione architetturale del maintainer. È la fonte unica per stabilire se un
elemento va nel tema padre `bootstrap_italia` o in un sottotema o modulo.
Le decisioni future si prendono applicando questa regola, senza ridiscuterla.

## Premessa

Il tema padre non serve solo ai comuni: serve a **tutti i siti della PA
italiana**, anche molto diversi tra loro (ministeri, regioni, ASL, scuole,
università, enti strumentali, comuni). Municipio3 è soltanto uno dei sottotemi.

## Regola

- **Padre**: l'implementazione Drupal del design system Bootstrap Italia/AGID.
- **Figlio** (o modulo): l'istanza di un ente.

**Domanda-test**, da applicare a ogni elemento senza eccezioni:

> Lo riuso tale e quale in un sito di un ente completamente diverso?

- Sì → padre.
- Dipende dalla struttura o dalla policy di un ente → figlio o modulo.

**Corollario**

- Quello che mappa 1:1 su un componente del design system è universale per
  definizione, perché il design system è unico per tutta la PA → padre.
- Quello che è *composizione* (quali menu, quali regioni, quali blocchi, quale
  policy) è dell'ente → figlio o modulo.

## Tabella di ripartizione

| Elemento | Padre | Figlio o modulo |
|---|---|---|
| SDC del design system (fedeli ad AGID, con slot e dati in ingresso documentati) | sì | — |
| Header slim, header center, header navbar, megamenu, bottomnav | componenti di presentazione | quali menu e blocchi ci finiscono |
| Footer | componente | contenuto, link e `data-element` del modello di sito (es. modello Comuni) |
| Dati di megamenu e bottomnav (colonne, titoli, immagine, CTA, icona per voce) | dati in ingresso del componente documentati | campi aggiuntivi sulle voci di menu e il modulo che li fornisce |
| Template generici del core: form (`input`, `select`, `fieldset`, `form-element`…) | sì | override solo per esigenze dell'ente |
| `menu.html.twig` generico (stile del design system, nessun nome di menu) | sì | `menu--<nome>.html.twig` legati ai menu del sito |
| Regioni | **no** (vedi Decisioni) | sì |
| Posizionamento dei blocchi, config dei blocchi | — | sì |
| Librerie della libreria BI3 e behavior di inizializzazione (`js/plugins.js`, `css/fonts.css`) | sì | disattivazione o tuning con `libraries-override` / `hook_js_settings_alter()` |
| Cookiebar, overlay di consenso, video player | componenti | policy di consenso: testi, servizi, memorizzazione, integrazione con la CMP |
| Webform, Views, Paragraphs | — | moduli di integrazione opzionali (vedi AGENTS.md, "Areas to merge or consolidate" e "Areas to defer") |
| Palette, logo, asset e CSS/JS di progetto | — | sì (AGENTS.md, "Thin base theme": il padre non li possiede) |

## Esempi dal repo

Stato al 26/11/2026.

**Già nel padre, conformi alla regola**

- `components/`: `accordion`, `alert`, `card`, `carousel`, `cookiebar`,
  `dropdown`, `hero`, `modal`, `steppers`, `timeline`, `tooltip`… Ognuno mappa
  1:1 su una pagina della documentazione AGID.
- `js/plugins.js` + `bootstrap_italia.libraries.yml`: mappa generica plugin →
  selettore (`VideoPlayer: '[data-bs-video]'`, `HeaderSticky`, `Tab`, …), che il
  sottotema può modificare con `hook_js_settings_alter()`.
- `bootstrap_italia.info.yml`: nessuna regione dichiarata.
- `css/fonts.css`: i `@font-face` della libreria (Titillium, Lora, Roboto Mono)
  al posto del caricamento via JS; il sottotema può disattivarli.
- `components/megamenu` (9daeb8f) e `components/bottomnav` (4cb5c25):
  componenti di presentazione con markup beta.9. Ricevono dati già costruiti
  (colonne, titoli, immagine, CTA; voci con icona, badge, segnalazione) e non
  conoscono i menu Drupal.
- `templates/form/` (86ae39d): template dei form del core con il markup
  AGID; `Input`, `InputNumber` e `InputPassword` nella mappa di
  `js/plugins.js`, quindi inizializzati anche sui form AJAX.
- Campi AGID dei form (26/12/2026). Per gli elementi del core bastano i
  template: `checkbox` come interruttore (`#bootstrap_italia_toggle`),
  `datetime`, `file`, `managed_file` e widget immagine. Per il markup fuori
  dalla Form API ci sono i componenti `transfer`, `upload`, `upload-avatar`,
  `upload-dragdrop` e `autocomplete` (quest'ultimo con
  `js/autocomplete.js`, disattivabile). L'invio dei file e la lettura delle
  liste restano a chi usa il componente.
- `templates/navigation/menu.html.twig` (29d718e): menu generico come lista
  di link AGID, senza alcun nome di menu.
- `templates/base/status-messages.html.twig` (26/12/2026): i messaggi di Drupal
  con il componente `alert`, uno per messaggio; `js/message.theme.js` dà lo
  stesso markup a quelli aggiunti da JavaScript.

**Spostati dal figlio (`tema-municipio3`) nel padre il 16/12/2026**

- `components/header-slim`, `header-center`, `header-navbar`, `footer`,
  `search-modal`, `back-to-top`: solo presentazione, con slot, dati in
  ingresso e testi sostituibili (`labels`, default in inglese tradotti da
  `translations/`). Contenuti, menu, social e `data-element` (es.
  `personal-area-login`, passato come `login.data_element`) restano
  nel figlio.
- `templates/navigation/pager.html.twig`: pager del core reso col componente
  `pagination`. Il figlio tiene il proprio override (link alla prima e
  all'ultima pagina, impostazioni del tema).
- L'SDC `icon` del figlio è stato eliminato: si usa `bootstrap_italia:icon`.

**Nel figlio (`tema-municipio3`), conformi alla regola**

- `templates/navigation/menu--main.html.twig` e `menu--slim-top.html.twig`:
  legati ai nomi dei menu del sito → restano nel figlio. Il padre fornisce
  il `menu.html.twig` generico da cui derivano.
- Regioni `header_slim_*`, `brand`, `header_center_*`, `header_nav`, `rating`…
  in `municipio3.info.yml` → restano nel figlio.
- `data-element` del footer (modello Comuni, valutazione AGID) → figlio.

**Mancano nel padre**: vedi "Stato di avanzamento".

## Stato di avanzamento

Checklist per applicare il criterio. Stato al 26/11/2026.

**Fatto**

- [x] Criterio scritto (questo documento) e richiamato in AGENTS.md.
- [x] Nessuna regione nel padre.
- [x] Mappa generica dei plugin in `js/plugins.js`, modificabile dal sottotema.
- [x] Componente `megamenu` (9daeb8f).
- [x] Componente `bottomnav` (4cb5c25).
- [x] Template dei form del core in `templates/form/` (86ae39d).
- [x] Inizializzazione di `Input`, `InputNumber` e `InputPassword` tramite la
  mappa di `js/plugins.js`: funziona sui form AJAX e su tutti i campi
  password, non solo sul primo (86ae39d).
- [x] `templates/navigation/menu.html.twig` generico (29d718e).

**Da fare nel padre**

- [ ] Componente `video-player` e overlay di consenso (vedi "Caso guida").
  **Rimandato per decisione del maintainer — richiede prima la scelta sulla
  policy di consenso/CMP.** Non riprenderlo finché quella scelta non è
  presa.
- [x] Interruttori, data e ora, upload, autocompletamento, trasferimento
  (26/12/2026).
- [ ] Misuratore di robustezza della password (la libreria genera l'id fisso
  `suggestions`, che si duplica con più campi).

**Di competenza del figlio o di un modulo (non nel padre)**

- [ ] Policy di consenso: servizi esterni ammessi, testi, memorizzazione della
  scelta, integrazione con la CMP, collegamento overlay → video.

**Lavoro futuro su `tema-municipio3`** (fuori da questo repo, non eseguito
qui; emerso dall'implementazione di megamenu e bottomnav)

- [ ] `templates/navigation/menu--main.html.twig` oggi rende un dropdown
  semplice (`a[href="#"][role=button].dropdown-toggle` +
  `ul.dropdown-menu`). Dovrà includere `bootstrap_italia:megamenu` per ogni
  voce di primo livello, passando i dati strutturati (colonne, titoli,
  immagine, CTA) ricavati dal menu e dai campi aggiuntivi.
- [ ] Le impostazioni legacy `navigation_header_megamenu_columns_lg` e
  `navigation_header_megamenu_columns_xl` non hanno equivalente nel padre: lì
  la larghezza di colonna deriva dal numero di colonne passate. Il figlio
  decide se dismetterle o tradurle in quante colonne costruire.

## Caso guida: video player

Non è un blocco tecnico ma una **composizione**.

- **Padre**: i pezzi.
  - Componente `video-player` (`video[data-bs-video]`, `track` per sottotitoli e
    capitoli, trascrizione) e componente di overlay di consenso
    (`.acceptoverlay`) fedeli ad AGID.
  - `VideoPlayer` nella mappa generica di `js/plugins.js` per il video nativo.
- **Figlio o modulo**: come si legano i pezzi alla policy dell'ente.
  - Quali servizi esterni sono ammessi (YouTube, Vimeo…) e i testi del consenso.
  - Dove viene memorizzata la scelta (la libreria usa `localStorage` `bs-ck3`)
    e se va integrata con la CMP del sito.
  - Il codice di collegamento per elemento: overlay creato con `{service}`,
    poi `setYouTubeVideo(url)`. Per questo `AcceptOverlay` non è registrato
    nella mappa generica (vedi docblock di `js/plugins.js` e AGENTS.md,
    "Library plugins and Drupal behaviors").

**Cookiebar**, stessa logica: il componente `cookiebar` sta nel padre; il
testo, la pagina delle preferenze, le categorie e l'eventuale CMP (la libreria
prevede solo "Accetto") sono policy dell'ente.

## Decisioni

1. **Il padre non dichiara regioni** (scelta consapevole). Il padre non impone
   struttura. Conseguenza: oggi `bootstrap_italia` è di fatto un **base theme**
   e non si usa da solo come tema di un sito. Ogni sito usa un sottotema che
   dichiara le proprie regioni.
2. I componenti di header, footer, megamenu e bottomnav vanno nel padre come
   **presentazione**. I dati che li riempiono (menu, campi extra, blocchi)
   sono dell'ente.
3. La policy di consenso (cookiebar, video esterni, CMP) è sempre dell'ente.
   Il padre fornisce solo i componenti.

## Prospettiva (non implementare ora)

Finito il lavoro sui comuni (`tema-municipio3`), si valuterà uno **starter
theme separato**, con regioni e struttura minima, per chi vuole un tema pronto
all'uso. Il padre resta pulito; lo starter è un progetto distinto, non una
modifica al padre.
