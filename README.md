<p align="center">
  <img src="assets/img/OnTime.png" alt="Logo OnTime" width="76">
</p>

<h1 align="center">OnTime — Orario Scolastico I.T.E.T. "Luigi Di Maggio"</h1>

<p align="center">
  Applicazione web PHP leggera e responsive per la consultazione rapida degli orari scolastici di <strong>Classi</strong>, <strong>Docenti</strong> e <strong>Aule</strong> dell'<strong>I.T.E.T. "Luigi Di Maggio"</strong> di San Giovanni Rotondo, progettata per affiancarsi all'esportazione di <strong>Orario Facile 10</strong> su <strong>Caddy</strong>.
</p>

---

## Anteprima

<table>
  <tr>
    <th width="50%">Desktop — Home</th>
    <th width="50%">Desktop — Orario</th>
  </tr>
  <tr>
    <td align="center" valign="top">
      <img src="docs/screenshots/desktop-home.jpg" alt="Home Desktop">
    </td>
    <td align="center" valign="top">
      <img src="docs/screenshots/desktop-orario.jpg" alt="Orario Desktop">
    </td>
  </tr>
</table>

<table>
  <tr>
    <th width="50%">Mobile — Home</th>
    <th width="50%">Mobile — Orario</th>
  </tr>
  <tr>
    <td align="center" valign="top">
      <img src="docs/screenshots/mobile-home.jpg" alt="Home Mobile" width="270">
    </td>
    <td align="center" valign="top">
      <img src="docs/screenshots/mobile-orario.jpg" alt="Orario Mobile" width="270">
    </td>
  </tr>
</table>

---

## Funzionalità principali (`v3.1.0`)

* **Ricerca predittiva e filtri (`index.php`):**
  * Barra di ricerca in tempo reale su classi, docenti, piani, laboratori e palestre, tollerante ad accenti, separatori e abbreviazioni (es. `p1-12`, `p112`, `pt1`, `pale1`, `lab inf`).
  * **Classi suddivise per indirizzo di studio:** raggruppamento automatico (*Amministrazione, Finanza e Marketing*, *Sistemi Informativi Aziendali*, *Biotecnologie Sanitarie*, *Elettrotecnica ed Elettronica*, *Informatica e Telecomunicazioni*) con filtri rapidi a chip per **Anno** e **Indirizzo**.
  * **Aule suddivise per piano e tipologia:** separazione automatica tra **Piano Terra**, **Primo Piano**, **Secondo Piano**, **Laboratori** e **Palestre** con filtri dedicati.
  * **Tab `★ Preferiti`:** salvataggio degli orari preferiti nel browser (`localStorage`), senza necessità di login.
* **Visualizzatore tabelle responsive (`orario.php`):**
  * **Desktop:** visualizzazione completa a 6 giorni senza scorrimento orizzontale.
  * **Mobile:** layout adattivo a 3 giorni con scorrimento orizzontale fluido, colonna degli orari fissa (`sticky`) e bordo continuo uniforme da `1px`.
  * **Evidenziazione del giorno corrente:** la colonna del giorno odierno (`LUN`–`SAB`) viene evidenziata automaticamente.
  * **Navigazione interna integrata:** tutti i link cliccabili all'interno delle celle (docenti, classi, aule e laboratori) vengono riscritti dinamicamente per restare all'interno dell'applicazione.
* **Tema Chiaro / Scuro, `OnTime` e PWA:** interfaccia minimal glass con cambio tema immediato salvato in `localStorage`, rilevamento del tema di sistema, icona dedicata `OnTime` e `manifest.webmanifest` per aggiungere il sito alla schermata Home su smartphone.

---

## Struttura del progetto

* `assets/css/style.css` — Stili responsive, tema chiaro/scuro e layout tabelle
* `assets/img/` — Logo dell'istituto e icona `OnTime.png`
* `assets/js/utils.js` — Ricerca predittiva, filtri a chip, preferiti, giorno corrente, tema e overlay caricamento
* `src/logica.php` — Parsing nomi file, indirizzi, piani, cache categorie e helper HTML
* `Classi/` — File `.html` delle classi esportati da Orario Facile 10
* `Docenti/` — File `.html` dei docenti esportati da Orario Facile 10
* `Aule/` — File `.html` delle aule, laboratori e palestre esportati da Orario Facile 10
* `index.php` — Schermata principale con ricerca, filtri e preferiti
* `orario.php` — Visualizzatore e parser delle tabelle orario
* `manifest.webmanifest` — Configurazione per aggiunta alla schermata Home (PWA)
* `pull_rapido.bat` / `push_rapido.bat` / `nuova_release.bat` — Script rapidi per Git e release
* `.gitignore` / `LICENSE` / `README.md` — Configurazione repository, licenza e documentazione

---

## Installazione e Integrazione con il Server della Scuola (Caddy)

### Requisiti
* Server web **Caddy** (o Apache/Nginx) con **PHP-FPM / PHP 8.0+** attivo.
* Nessun database richiesto: l'applicazione legge direttamente le cartelle `Classi/`, `Docenti/` e `Aule/` già generate da Orario Facile 10.

### 1. Utilizzo diretto sul server della scuola (Caddy)
Sul server dove Orario Facile 10 pubblica già le directory `Classi/`, `Docenti/` e `Aule/` (es. `orario.itdimaggio.edu.it/2026/`):
1. Copia i file dell'applicazione (`index.php`, `orario.php`, `manifest.webmanifest`, `src/`, `assets/`) nella stessa directory dell'anno scolastico, accanto alle cartelle `Classi/`, `Docenti/` e `Aule/`.
2. Abilita PHP-FPM nel `Caddyfile` del dominio dando priorità a `index.php` rispetto all'eventuale `index.html` di Orario Facile 10:

```caddyfile
orario.itdimaggio.edu.it {
    root * /var/www/orario
    encode zstd gzip

    php_fastcgi unix//run/php/php-fpm.sock {
        index index.php
    }

    file_server {
        index index.php
    }
}
```

3. Ogni volta che Orario Facile 10 aggiorna i file `.html` nelle tre cartelle, la web app riflette immediatamente le modifiche senza richiedere alcun intervento manuale.

### 2. Importazione rapida in locale per test o sviluppo
Per testare l'applicazione su un PC locale (es. XAMPP su Windows) scaricando tutti gli orari aggiornati dal server Caddy della scuola, apri PowerShell nella cartella del progetto ed esegui:

```powershell
Add-Type -AssemblyName System.Web
foreach ($cat in @("Classi", "Docenti", "Aule")) {
    New-Item -ItemType Directory -Force -Path $cat | Out-Null
    $base = "https://orario.itdimaggio.edu.it/2026/$cat/"
    $html = (Invoke-WebRequest -Uri $base -UseBasicParsing).Content
    $links = [regex]::Matches($html, 'href="([^"]+\.html)"') |
             ForEach-Object { [System.Net.WebUtility]::HtmlDecode($_.Groups[1].Value) } |
             Select-Object -Unique

    foreach ($href in $links) {
        $file = Split-Path -Leaf ([uri]::UnescapeDataString($href))
        $url  = $base + [uri]::EscapeUriString($file)
        Invoke-WebRequest -Uri $url -OutFile (Join-Path $cat $file)
    }
}
```

Apri poi `http://localhost/Gestione_Orari_ITET_Di_Maggio/index.php` nel browser.

---

## Licenza

Distribuito sotto licenza inclusa nel file [`LICENSE`](LICENSE).
