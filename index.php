<?php require_once __DIR__ . '/src/logica.php'; ?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orario Scolastico - I.T.E.T. "Luigi Di Maggio"</title>
    <script>
        const t = localStorage.getItem('tema') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.dataset.theme = t;
    </script>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <script src="assets/js/utils.js?v=<?= filemtime(__DIR__ . '/assets/js/utils.js') ?>" defer></script>
</head>
<body>
    <main class="card">
        <button type="button" id="theme-toggle" class="theme-btn btn-floating" aria-label="Cambia tema">
            <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
            <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        </button>

        <header class="card-header">
            <img src="assets/img/logo.png" alt="Logo I.T.E.T. Luigi Di Maggio" class="logo">
            <h1>Orario Scolastico</h1>
            <p class="sottotitolo">Istituto Tecnico Economico Tecnologico "Luigi Di Maggio" — San Giovanni Rotondo</p>
            <span class="badge-anno">Anno Scolastico 2026/2027</span>
        </header>

        <section class="ricerca">
            <div class="tabs" role="tablist">
                <button type="button" class="tab active" data-cat="tutti">Tutto</button>
                <button type="button" class="tab" data-cat="Classe">Classi</button>
                <button type="button" class="tab" data-cat="Docente">Docenti</button>
                <button type="button" class="tab" data-cat="Aula">Aule e Lab.</button>
            </div>

            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" id="q" placeholder="Cerca classe, docente o aula e premi Invio..." autocomplete="off">
                <button type="button" id="clear-q" hidden>&times;</button>
            </div>
        </section>

        <?php
        $sezioni = [
            ['titolo' => 'Classi',            'tipo' => 'Classe',  'dati' => $classi,  'classeGriglia' => 'grid-classi'],
            ['titolo' => 'Docenti',           'tipo' => 'Docente', 'dati' => $docenti, 'classeGriglia' => ''],
            ['titolo' => 'Aule e Laboratori', 'tipo' => 'Aula',    'dati' => $aule,    'classeGriglia' => ''],
        ];
        ?>

        <div class="griglie">
            <?php foreach ($sezioni as $sez): if (!$sez['dati']) continue; ?>
                <section class="sezione" data-tipo="<?= e($sez['tipo']) ?>">
                    <div class="sezione-head">
                        <h2><?= e($sez['titolo']) ?></h2>
                        <span class="count"><?= count($sez['dati']) ?></span>
                    </div>
                    <div class="grid <?= e($sez['classeGriglia']) ?>">
                        <?php foreach ($sez['dati'] as $item): ?>
                            <a href="<?= e($item['url']) ?>"
                               class="item <?= 'tipo-' . strtolower($sez['tipo']) ?>"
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