================================================================================

GESTIONE ORARIO SCOLASTICO - I.T.E.T. "LUIGI DI MAGGIO" (SAN GIOVANNI ROTONDO)

================================================================================



1. DESCRIZIONE DEL PROGETTO

--------------------------------------------------------------------------------

Web app moderna, responsiva e leggera (senza database) progettata per

sostituire l'indice statico generato da Orario Facile 10.

Il sistema legge automaticamente i file HTML esportati nelle cartelle Classi,

Docenti e Aule, offrendo:

- Ricerca istantanea per classe, docente o aula (con apertura rapida via Invio).

- Filtri rapidi per categoria (Tutto, Classi, Docenti, Aule e Lab.).

- Visualizzazione integrata delle tabelle orarie nella stessa veste grafica.

- Tema chiaro e tema scuro sincronizzati con le preferenze di sistema.





2. REQUISITI DI SISTEMA

--------------------------------------------------------------------------------

- Server Web (Apache / Nginx / IIS) con PHP 8.0 o superiore.

- Nessun database (MySQL/MariaDB) richiesto.





3. STRUTTURA DEI FILE E DELLE CARTELLE

--------------------------------------------------------------------------------

La cartella principale del sito deve contenere la seguente struttura:



/ (Root del sito orari)

├── index.php               -> Pagina principale con ricerca e griglie orari

├── orario.php              -> Visualizzatore integrato delle singole tabelle

├── README.txt              -> Questo file di documentazione

├── src/

│   └── logica.php          -> Lettura file system, formattazione nomi e sicurezza

├── assets/

│   ├── css/

│   │   └── style.css       -> Foglio di stile (tema chiaro/scuro e responsive)

│   ├── js/

│   │   └── utils.js        -> Gestione ricerca live, filtri tab e cambio tema

│   └── img/

│       └── logo.png        -> Logo ufficiale dell'Istituto (sfondo trasparente)

├── Classi/                 -> File .html delle classi (esportati da Orario Facile)

├── Docenti/                -> File .html dei docenti (esportati da Orario Facile)

└── Aule/                   -> File .html delle aule/lab. (esportati da Orario Facile)





4. INSTALLAZIONE E CONFIGURAZIONE INIZIALE

--------------------------------------------------------------------------------

1. Caricare tutti i file e le cartelle sopra indicati nella directory pubblica

   del server web (es. /var/www/html/orario/ o public_html/orario/).

2. Eliminare l'eventuale vecchio file "index.html" generato da Orario Facile

   nella root, affinche' il server carichi automaticamente "index.php".

3. Verificare che i permessi di lettura siano attivi su tutte le cartelle

   (chmod 755 per le directory, chmod 644 per i file).





5. PROCEDURA DI AGGIORNAMENTO DELL'ORARIO (PER SEGRETERIA / TECNICI)

--------------------------------------------------------------------------------

Quando viene elaborato un nuovo orario con Orario Facile 10:

1. Esportare l'orario in formato HTML dal programma.

2. Copiare e sovrascrivere SOLO il contenuto delle tre cartelle:

   - Classi/

   - Docenti/

   - Aule/

   (Si consiglia di svuotare prima le tre cartelle sul server se sono state

   eliminate classi, docenti o aule rispetto alla versione precedente).

3. NON caricare/sovrascrivere il file "index.html" esportato da Orario Facile.

4. Non e' necessario modificare alcun file PHP, CSS o JS: l'elenco si

   aggiorna automaticamente al caricamento della pagina.





6. CAMBIO ANNO SCOLASTICO

--------------------------------------------------------------------------------

All'inizio del nuovo anno scolastico, aggiornare la dicitura

"Anno Scolastico 2026/2027" nei seguenti due file:

- index.php  (riga 25 circa, dentro <span class="badge-anno">)

- orario.php (riga 44 circa, dentro <span class="badge-anno">)





7. SICUREZZA E MANUTENZIONE

--------------------------------------------------------------------------------

- Il file orario.php filtra i parametri GET tramite basename() e whitelist

  delle sole cartelle consentite (Classi, Docenti, Aule) per prevenire

  accessi non autorizzati (Path Traversal).

- Le versioni di style.css e utils.js includono automaticamente il timestamp

  di ultima modifica (?v=...) per evitare problemi di cache nei browser dopo

  eventuali modifiche grafiche.

================================================================================