# Orario Scolastico — I.T.E.T. "Luigi Di Maggio"

Applicazione web PHP leggera e responsive per la consultazione rapida degli orari scolastici di **Classi**, **Docenti** e **Aule** dell'**Istituto Tecnico Economico Tecnologico "Luigi Di Maggio"** di San Giovanni Rotondo, progettata per affiancarsi direttamente all'esportazione web di **Orario Facile 10** servita tramite **Caddy**.

---

## Funzionalità principali (`v2.0.0`)

* **Ricerca istantanea e filtri avanzati (`index.php`):**
  * Barra di ricerca in tempo reale su classi, docenti, piani, laboratori e palestre.
  * **Classi suddivise per indirizzo di studio:** raggruppamento automatico (*Amministrazione, Finanza e Marketing*, *Sistemi Informativi Aziendali*, *Biotecnologie Sanitarie*, *Elettrotecnica ed Elettronica*, *Informatica e Telecomunicazioni*) con filtri rapidi a chip per **Anno** e **Indirizzo**.
  * **Aule suddivise per piano e tipologia:** separazione automatica tra **Piano Terra**, **Primo Piano**, **Secondo Piano**, **Laboratori** e **Palestre** con filtri dedicati.
* **Visualizzatore tabelle responsive (`orario.php`):**
  * **Desktop:** visualizzazione completa a 6 giorni senza scorrimento orizzontale.
  * **Mobile:** layout adattivo a 3 giorni con scorrimento orizzontale fluido, colonna degli orari fissa (`sticky`) e bordo continuo uniforme da `1px`.
  * **Navigazione interna integrata:** tutti i link cliccabili all'interno delle celle (docenti, classi, aule e laboratori) vengono riscritti dinamicamente per restare all'interno dell'interfaccia dell'applicazione.
* **Tema Chiaro / Scuro:** cambio tema immediato con salvataggio automatico delle preferenze nel browser (`localStorage`) e rilevamento automatico del tema di sistema.

---

## Struttura del progetto

* `assets/css/style.css` — Stili responsive, tema chiaro/scuro e layout tabelle
* `assets/img/` — Logo e risorse grafiche dell'istituto
* `assets/js/utils.js` — Ricerca live, filtri a chip, tema e overlay caricamento
* `src/logica.php` — Parsing nomi file, indirizzi, piani e helper HTML
* `Classi/` — File `.html` delle classi esportati da Orario Facile 10
* `Docenti/` — File `.html` dei docenti esportati da Orario Facile 10
* `Aule/` — File `.html` delle aule, laboratori e palestre esportati da Orario Facile 10
* `index.php` — Schermata principale con ricerca e filtri
* `orario.php` — Visualizzatore e parser delle tabelle orario
* `.gitignore` / `LICENSE` / `README.md` — Configurazione repository, licenza e documentazione

---

## Installazione e Integrazione con il Server della Scuola (Caddy)

### Requisiti
* Server web **Caddy** (o Apache/Nginx) con **PHP-FPM / PHP 8.0+** attivo.
* Nessun database richiesto: l'applicazione legge direttamente le cartelle `Classi/`, `Docenti/` e `Aule/` già generate da Orario Facile 10.

### 1. Utilizzo diretto sul server della scuola (Caddy)
Sul server dove Orario Facile 10 pubblica già le directory `Classi/`, `Docenti/` e `Aule/` (es. `orario.itdimaggio.edu.it/2026/`):
1. Copia i file dell'applicazione (`index.php`, `orario.php`, `src/`, `assets/`) nella stessa directory dell'anno scolastico, accanto alle cartelle `Classi/`, `Docenti/` e `Aule/`.
2. Abilita PHP-FPM nel `Caddyfile` del dominio in modo che `index.php` venga servito automaticamente come pagina principale al posto dell'elenco directory:

```caddyfile
orario.itdimaggio.edu.it {
    root * /var/www/orario
    encode gzip
    php_fastcgi unix//run/php/php-fpm.sock
    file_server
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
