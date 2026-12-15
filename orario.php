<?php
require_once __DIR__ . '/src/logica.php';

$cat  = $_GET['cat'] ?? '';
$file = basename($_GET['file'] ?? '');
$cartelleValide = ['Classi' => 'Classe', 'Docenti' => 'Docente', 'Aule' => 'Aula'];

if (!isset($cartelleValide[$cat]) || $file === '' || pathinfo($file, PATHINFO_EXTENSION) !== 'html') {
    header('Location: index.php');
    exit;
}

$percorso = __DIR__ . "/{$cat}/{$file}";
if (!is_file($percorso)) {
    header('Location: index.php');
    exit;
}

$html = file_get_contents($percorso);
$titolo = formattaNome(pathinfo($file, PATHINFO_FILENAME), $cartelleValide[$cat]);
$prefisso = match ($cat) {
    'Classi'  => 'Classe ',
    'Docenti' => 'Docente: ',
    'Aule'    => 'Aula ',
};

// Rimuove l'intestazione testuale grigia di Orario Facile sopra la tabella
$html = preg_replace('/<body\b[^>]*>.*?(<table\b)/is', '<body>$1', $html, 1);

// Elimina completamente il vecchio link "[Indice tabelle orario]" di Orario Facile
$html = preg_replace('/\[?\s*<a\b[^>]*>\s*\[?Indice tabelle orario\]?\s*<\/a>\s*\]?/i', '', $html);

$cssVer = filemtime(__DIR__ . '/assets/css/style.css');
$jsVer  = filemtime(__DIR__ . '/assets/js/utils.js');

$headAssets = <<<HTML
<script>
    const t = localStorage.getItem('tema') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    document.documentElement.dataset.theme = t;
</script>
<link rel="stylesheet" href="assets/css/style.css?v={$cssVer}">
<script src="assets/js/utils.js?v={$jsVer}" defer></script>
HTML;

$aperturaCard = '<main class="card card-orario">'
    . '<a href="index.php" class="btn-indietro btn-floating-left">&larr; Torna alla ricerca</a>'
    . '<button type="button" id="theme-toggle" class="theme-btn btn-floating" aria-label="Cambia tema">'
    . '<svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>'
    . '<svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>'
    . '</button>'
    . '<header class="card-header">'
    . '<img src="assets/img/logo.png" alt="Logo I.T.E.T. Luigi Di Maggio" class="logo">'
    . '<h1>Orario Scolastico</h1>'
    . '<p class="sottotitolo">Istituto Tecnico Economico Tecnologico "Luigi Di Maggio" — San Giovanni Rotondo</p>'
    . '<span class="badge-anno">Anno Scolastico 2026/2027</span>'
    . '</header>'
    . '<h2 class="titolo-orario">' . e($prefisso . $titolo) . '</h2>';

$html = preg_replace('/<\/head>/i', $headAssets . '</head>', $html, 1);
$html = preg_replace('/(<body\b[^>]*>)/i', '$1' . $aperturaCard, $html, 1);
$html = preg_replace('/<\/body>/i', '</main></body>', $html, 1);

echo $html;