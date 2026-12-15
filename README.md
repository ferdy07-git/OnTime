# Orario Scolastico — I.T.E.T. "Luigi Di Maggio"

Web app PHP responsive e senza database progettata per modernizzare la consultazione degli orari scolastici dell'**Istituto Tecnico Economico Tecnologico "Luigi Di Maggio"** di San Giovanni Rotondo (FG), esportati dal software **Orario Facile 10**.

---

## 1. Descrizione del progetto

Il sistema legge automaticamente i file HTML esportati nelle cartelle `Classi/`, `Docenti/` e `Aule/`, sostituendo l'indice statico generato da Orario Facile 10 con un'interfaccia moderna:

* **Ricerca istantanea:** filtro in tempo reale per classe, docente o aula con apertura rapida premendo `Invio`.
* **Filtri per categoria:** schede rapide per *Tutto*, *Classi*, *Docenti* e *Aule e Lab.*.
* **Visualizzazione integrata (`orario.php`):** incapsula le tabelle orarie originali nella stessa veste grafica dell'istituto.
* **Tema Chiaro e Tema Scuro:** sincronizzato con le preferenze di sistema, salvato in `localStorage` e dotato di protezione per mantenere legibili le celle delle tabelle.

---

## 2. Requisiti di sistema

* **Server Web:** Apache, Nginx o IIS con **PHP 8.0** o superiore.
* **Database:** nessuno (non richiede MySQL/MariaDB).

---

## 3. Struttura dei file e delle cartelle

```text
Gestione_Orari_ITET_Di_Maggio/
├── index.php               # Pagina principale con ricerca e griglie orari
├── orario.php              # Visualizzatore integrato delle singole tabelle
├── README.md               # Documentazione del progetto
├── LICENSE                 # Licenza MIT
├── .gitignore              # Esclude gli orari reali mantenendo le cartelle (.gitkeep)
├── src/
│   └── logica.php          # Lettura file system, formattazione nomi e sicurezza
├── assets/
│   ├── css/
│   │   └── style.css       # Foglio di stile (tema chiaro/scuro e responsive)
│   ├── js/
│   │   └── utils.js        # Gestione ricerca live, filtri tab e cambio tema
│   └── img/
│       └── logo.png        # Logo ufficiale dell'Istituto (sfondo trasparente)
├── Classi/                 # File .html delle classi (esportati da Orario Facile)
├── Docenti/                # File .html dei docenti (esportati da Orario Facile)
└── Aule/                   # File .html delle aule/lab. (esportati da Orario Facile)
```

---

## 4. Installazione e configurazione iniziale

1. Caricare tutti i file e le cartelle nella directory pubblica del server web (es. `/var/www/html/orario/` o `public_html/orario/`).
2. Eliminare l'eventuale vecchio file `index.html` generato da Orario Facile nella root, affinché il server carichi automaticamente `index.php`.
3. Verificare che i permessi di lettura siano attivi su tutte le cartelle (`chmod 755` per le directory, `chmod 644` per i file).

---

## 5. Procedura di aggiornamento dell'orario (per Segreteria / Tecnici)

Quando viene elaborato un nuovo orario con **Orario Facile 10**:

1. Esportare l'orario in formato HTML dal programma.
2. Copiare e sovrascrivere **solo** il contenuto delle tre cartelle:
   * `Classi/`
   * `Docenti/`
   * `Aule/`
   *(Si consiglia di svuotare prima le tre cartelle sul server se sono state eliminate classi, docenti o aule rispetto alla versione precedente).*
3. **Non** caricare/sovrascrivere il file `index.html` esportato da Orario Facile.
4. Non è necessario modificare alcun file PHP, CSS o JS: l'elenco si aggiorna automaticamente al caricamento della pagina.

---

## 6. Cambio Anno Scolastico

All'inizio del nuovo anno scolastico, aggiornare la dicitura `Anno Scolastico 2026/2027` nei seguenti due file:

* `index.php` (riga 25 circa, dentro `<div class="anno-badge">`)
* `orario.php` (riga 44 circa, dentro `<div class="anno-badge">`)

---

## 7. Sicurezza e manutenzione

* **Protezione Path Traversal:** il file `orario.php` filtra i parametri `GET` tramite `basename()` e una whitelist delle sole cartelle consentite (`Classi`, `Docenti`, `Aule`) per prevenire accessi non autorizzati.
* **Cache Busting automatico:** i collegamenti a `style.css` e `utils.js` includono automaticamente il timestamp di ultima modifica (`?v=...`) per evitare problemi di cache nei browser dopo eventuali aggiornamenti grafici.
