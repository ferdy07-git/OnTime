<?php
require_once __DIR__ . '/src/logica.php';

$cat  = $_GET['cat'] ?? '';
$file = basename($_GET['file'] ?? '');
$mappaCat = [
    'Classi'  => ['Classe',  'Classe '],
    'Docenti' => ['Docente', 'Docente: '],
    'Aule'    => ['Aula',    'Aula '],
];

$percorso = __DIR__ . "/{$cat}/{$file}";
if (!isset($mappaCat[$cat]) || pathinfo($file, PATHINFO_EXTENSION) !== 'html' || !is_file($percorso)) {
    header('Location: index.php');
    exit;
}

[$tipo, $prefisso] = $mappaCat[$cat];
$titolo = formattaNome(pathinfo($file, PATHINFO_FILENAME), $tipo);
$html = file_get_contents($percorso);

// Pulizia markup esportato da Orario Facile 10
$html = preg_replace([
    '/<body\b[^>]*>.*?(<table\b)/is',
    '/\[?\s*<a\b[^>]*>\s*\[?Indice tabelle orario\]?\s*<\/a>\s*\]?/i',
    '/(<(?:table|tr|td|th)\b[^>]*?)\s+(?:width|height|border|bordercolor|cellspacing|cellpadding|style)=["\']?[^"\'>]+["\']?/i',
    '/<meta\s+name=["\']viewport["\'][^>]*>/i',
], ['<body>$1', '', '$1', ''], $html);

$cssVer = filemtime(__DIR__ . '/assets/css/style.css');
$jsVer  = filemtime(__DIR__ . '/assets/js/utils.js');

$headAssets = <<<HTML
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>
    document.documentElement.dataset.theme = localStorage.getItem('tema')
        || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
</script>
<link rel="stylesheet" href="assets/css/style.css?v={$cssVer}">
<script src="assets/js/utils.js?v={$jsVer}" defer></script>
HTML;

$aperturaCard = '<main class="card card-orario">'
    . '<a href="index.php" class="btn-indietro btn-floating-left">&larr; Torna alla ricerca</a>'
    . renderIntestazione()
    . '<h2 class="titolo-orario">' . e($prefisso . $titolo) . '</h2>';

$html = preg_replace(
    ['/<\/head>/i', '/(<body\b[^>]*>)/i', '/(<table\b)/i', '/(<\/table>)/i', '/<\/body>/i'],
    [$headAssets . '</head>', '$1' . $aperturaCard, '<div class="table-scroll">$1', '$1</div>', '</main></body>'],
    $html,
    1
);

echo $html;