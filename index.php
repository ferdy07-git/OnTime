<?php
require_once __DIR__ . '/src/logica.php';

$cssVer = filemtime(__DIR__ . '/assets/css/style.css') ?: 0;
$jsVer  = filemtime(__DIR__ . '/assets/js/utils.js') ?: 0;
$mClassi  = @filemtime(__DIR__ . '/Classi') ?: 0;
$mDocenti = @filemtime(__DIR__ . '/Docenti') ?: 0;
$mAule    = @filemtime(__DIR__ . '/Aule') ?: 0;
$lastModified = max(
    filemtime(__FILE__) ?: 0,
    filemtime(__DIR__ . '/src/logica.php') ?: 0,
    $cssVer,
    $jsVer,
    $mClassi,
    $mDocenti,
    $mAule
);
inviaCacheHeaders("index|{$mClassi}|{$mDocenti}|{$mAule}", $lastModified);

$classi  = caricaCategoria('Classi', 'Classe');
$docenti = caricaCategoria('Docenti', 'Docente');
$aule    = caricaCategoria('Aule', 'Aula');

// Raggruppamento Classi
$classiPerGruppo = [];
$anniDisponibili = [];
foreach ($classi as $c) {
    $classiPerGruppo[$c['gruppo']][] = $c;
    if ($c['anno'] !== '') $anniDisponibili[$c['anno']] = true;
}
ksort($classiPerGruppo);
ksort($anniDisponibili);
$indirizziDisponibili = array_keys($classiPerGruppo);

// Raggruppamento Aule (ordine logico: piani in salita, poi Laboratori, poi Palestre)
$ordineGruppiAule = [
    'Piano Terra'   => 1,
    'Primo Piano'   => 2,
    'Secondo Piano' => 3,
    'Terzo Piano'   => 4,
    'Altre aule'           => 5,
    'Laboratori'           => 6,
    'Palestre'             => 7,
];

$aulePerGruppo = [];
$pianiDisponibili = [];
$tipiAulaDisponibili = [];
foreach ($aule as $a) {
    $aulePerGruppo[$a['gruppo']][] = $a;
    if ($a['piano'] !== '') $pianiDisponibili[$a['piano']] = $ordineGruppiAule[$a['piano']] ?? 99;
    if ($a['tipoAula'] !== '') $tipiAulaDisponibili[$a['tipoAula']] = true;
}
uksort($aulePerGruppo, fn($a, $b) => ($ordineGruppiAule[$a] ?? 50) <=> ($ordineGruppiAule[$b] ?? 50));
asort($pianiDisponibili);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0e7490">
    <link rel="icon" type="image/png" href="assets/img/OnTime.png">
    <link rel="apple-touch-icon" href="assets/img/OnTime.png">
    <link rel="manifest" href="manifest.webmanifest">
    <title>OnTime — Orario Scolastico I.T.E.T. "Luigi Di Maggio"</title>
    <script>
        document.documentElement.dataset.theme = localStorage.getItem('tema')
            || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    </script>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= $cssVer ?>">
    <script src="assets/js/utils.js?v=<?= $jsVer ?>" defer></script>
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
                <button type="button" class="tab tab-fav" data-cat="Preferiti">&#9733; Preferiti</button>
            </div>

            <div class="search-box">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" id="q" placeholder="Cerca classe, docente, piano, laboratorio o palestra..." autocomplete="off">
                <span class="search-spinner" aria-hidden="true"></span>
                <button type="button" id="clear-q" hidden>&times;</button>
            </div>

            <?php if ($classi): ?>
                <div class="filtri-extra" id="filtri-classi" hidden>
                    <div class="filtro-gruppo">
                        <span class="filtro-label">Anno:</span>
                        <button type="button" class="chip active" data-filter="anno" data-val="tutti">Tutti</button>
                        <?php foreach (array_keys($anniDisponibili) as $anno): ?>
                            <button type="button" class="chip" data-filter="anno" data-val="<?= e($anno) ?>"><?= e($anno) ?>ª</button>
                        <?php endforeach; ?>
                    </div>

                    <?php if (count($indirizziDisponibili) > 1): ?>
                        <div class="filtro-gruppo">
                            <span class="filtro-label">Indirizzo:</span>
                            <button type="button" class="chip active" data-filter="gruppo" data-val="tutti">Tutti</button>
                            <?php foreach ($indirizziDisponibili as $ind): ?>
                                <button type="button" class="chip" data-filter="gruppo" data-val="<?= e($ind) ?>"><?= e($ind) ?></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($aule): ?>
                <div class="filtri-extra" id="filtri-aule" hidden>
                    <div class="filtro-gruppo">
                        <span class="filtro-label">Tipologia:</span>
                        <button type="button" class="chip active" data-filter="tipoAula" data-val="tutti">Tutte</button>
                        <?php foreach (['Aula' => 'Aule', 'Laboratorio' => 'Laboratori', 'Palestra' => 'Palestre'] as $chiave => $etichetta): ?>
                            <?php if (isset($tipiAulaDisponibili[$chiave])): ?>
                                <button type="button" class="chip" data-filter="tipoAula" data-val="<?= e($chiave) ?>"><?= e($etichetta) ?></button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <?php if (count($pianiDisponibili) > 1): ?>
                        <div class="filtro-gruppo">
                            <span class="filtro-label">Piano:</span>
                            <button type="button" class="chip active" data-filter="piano" data-val="tutti">Tutti</button>
                            <?php foreach (array_keys($pianiDisponibili) as $piano): ?>
                                <button type="button" class="chip" data-filter="piano" data-val="<?= e($piano) ?>"><?= e($piano) ?></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="preferiti-box" id="preferiti-box" hidden>
            <div class="sezione-head">
                <h2>I tuoi preferiti</h2>
                <span class="count" id="preferiti-count">0</span>
            </div>
            <div class="grid" id="preferiti-grid"></div>
            <p class="empty-msg" id="preferiti-empty" hidden>Nessun preferito salvato. Apri un orario e clicca su ☆ Preferito per aggiungerlo qui.</p>
        </section>

        <div class="griglie">
            <?php if ($classi): ?>
                <section class="sezione" data-tipo="Classe">
                    <div class="sezione-head">
                        <h2>Classi</h2>
                        <span class="count"><?= count($classi) ?></span>
                    </div>

                    <div class="sottogruppi">
                        <?php foreach ($classiPerGruppo as $gruppo => $elenco): ?>
                            <div class="sottogruppo">
                                <h3 class="sottogruppo-titolo">
                                    <?= e($gruppo) ?>
                                    <span class="sub-count"><?= count($elenco) ?></span>
                                </h3>
                                <div class="grid grid-classi">
                                    <?php foreach ($elenco as $item): ?>
                                        <a href="<?= e($item['url']) ?>"
                                           class="item tipo-classe"
                                           data-anno="<?= e($item['anno']) ?>"
                                           data-gruppo="<?= e($item['gruppo']) ?>"
                                           data-search="<?= e($item['search']) ?>">
                                            <?= e($item['label']) ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($docenti): ?>
                <section class="sezione" data-tipo="Docente">
                    <div class="sezione-head">
                        <h2>Docenti</h2>
                        <span class="count"><?= count($docenti) ?></span>
                    </div>
                    <div class="grid">
                        <?php foreach ($docenti as $item): ?>
                            <a href="<?= e($item['url']) ?>"
                               class="item tipo-docente"
                               data-search="<?= e($item['search']) ?>">
                                <?= e($item['label']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($aule): ?>
                <section class="sezione" data-tipo="Aula">
                    <div class="sezione-head">
                        <h2>Aule, Laboratori e Palestre</h2>
                        <span class="count"><?= count($aule) ?></span>
                    </div>

                    <div class="sottogruppi">
                        <?php foreach ($aulePerGruppo as $gruppo => $elenco): ?>
                            <div class="sottogruppo">
                                <h3 class="sottogruppo-titolo">
                                    <?= e($gruppo) ?>
                                    <span class="sub-count"><?= count($elenco) ?></span>
                                </h3>
                                <div class="grid">
                                    <?php foreach ($elenco as $item): ?>
                                        <a href="<?= e($item['url']) ?>"
                                           class="item tipo-aula"
                                           data-tipo-aula="<?= e($item['tipoAula']) ?>"
                                           data-piano="<?= e($item['piano']) ?>"
                                           data-search="<?= e($item['search']) ?>">
                                            <?= e($item['label']) ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <p class="empty-msg" id="no-results" hidden>Nessun orario trovato.</p>
        </div>
        <?= renderFooter() ?>
    </main>
</body>
</html>