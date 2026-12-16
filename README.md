# Orario Scolastico — I.T.E.T. "Luigi Di Maggio"

Applicazione web PHP leggera e responsive per la consultazione rapida degli orari scolastici di **Classi**, **Docenti** e **Aule** dell'**Istituto Tecnico Economico Tecnologico "Luigi Di Maggio"** di San Giovanni Rotondo, progettata per valorizzare e rendere navigabili i file HTML esportati da **Orario Facile 10**.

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

## Requisiti e Avvio

### Requisiti
* Server web con **PHP 8.0 o superiore** (es. Apache/XAMPP, Nginx o Caddy).
* Nessun database richiesto: l'applicazione legge direttamente i file `.html` nelle cartelle locali.

### Come avviarlo
1. Copia la cartella del progetto nella directory principale del tuo server web (es. `htdocs/` su XAMPP o `/var/www/html/` su Linux).
2. Inserisci i file `.html` esportati da **Orario Facile 10** nelle rispettive cartelle:
   * `Classi/`
   * `Docenti/`
   * `Aule/`
3. Apri dal browser `http://localhost/Gestione_Orari_ITET_Di_Maggio/index.php`.

---

## Aggiornamento degli orari

Per aggiornare l'orario durante l'anno scolastico è sufficiente sostituire i file `.html` all'interno delle cartelle `Classi/`, `Docenti/` e `Aule/`: la web app riconoscerà automaticamente eventuali nuove classi, docenti, laboratori o variazioni senza richiedere modifiche al codice.

---

## Licenza

Distribuito sotto licenza inclusa nel file [`LICENSE`](LICENSE).
