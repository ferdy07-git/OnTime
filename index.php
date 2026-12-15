<?php
require_once __DIR__ . '/src/logica.php';

$sezioni = [
    ['titolo' => 'Classi',            'tipo' => 'Classe',  'dati' => caricaCategoria('Classi', 'Classe'),   'griglia' => 'grid-classi'],
    ['titolo' => 'Docenti',           'tipo' => 'Docente', 'dati' => caricaCategoria('Docenti', 'Docente'), 'griglia' => ''],
    ['titolo' => 'Aule e Laboratori', 'tipo' => 'Aula',    'dati' => caricaCategoria('Aule', 'Aula'),       'griglia' => ''],
];
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orario Scolastico - I.T.E.T. "Luigi Di Maggio"</title>
    <script>
        document.documentElement.dataset.theme = localStorage.getItem('tema')
            || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    </script>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <script src="assets/js/utils.js?v=<?= filemtime(__DIR__ . '/assets/js/utils.js') ?>" defer></script>
</head>
<body>
    <main class="card">
        <?= renderIntestazione() ?>

        <section class="ricerca">
            <div class="tabs" role="tablist">
                <button type="button" class="tab active" data-cat="tutti">Tutto</button>
                <button type="button" class="tab" data-cat="Classe">Classi</button>
                <button type="button" class="tab" data-cat="Docente">Docenti</button>
                <button type="button" class="tab" data-cat="Aula">Aule</button>
            </div>

            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" id="q" placeholder="Cerca classe, docente o aula e premi Invio..." autocomplete="off">
                <span class="search-spinner" aria-hidden="true"></span>
                <button type="button" id="clear-q" hidden>&times;</button>
            </div>
        </section>

        <div class="griglie">
            <?php foreach ($sezioni as $sez): if (!$sez['dati']) continue; ?>
                <section class="sezione" data-tipo="<?= e($sez['tipo']) ?>">
                    <div class="sezione-head">
                        <h2><?= e($sez['titolo']) ?></h2>
                        <span class="count"><?= count($sez['dati']) ?></span>
                    </div>
                    <div class="grid <?= e($sez['griglia']) ?>">
                        <?php foreach ($sez['dati'] as $item): ?>
                            <a href="<?= e($item['url']) ?>"
                               class="item tipo-<?= strtolower($sez['tipo']) ?>"
                               data-search="<?= e($item['search']) ?>">
                                <?= e($item['label']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <p class="empty-msg" id="no-results" hidden>Nessun orario trovato.</p>
        </div>
    </main>
</body>
</html>