<?php
require_once __DIR__ . '/src/logica.php';

$cat  = is_string($_GET['cat'] ?? null) ? $_GET['cat'] : '';
$file = is_string($_GET['file'] ?? null) ? basename($_GET['file']) : '';
$mappaCat = [
    'Classi'  => ['Classe',  'ORARIO CLASSE '],
    'Docenti' => ['Docente', 'ORARIO DOCENTE '],
    'Aule'    => ['Aula',    'OCCUPAZIONE '],
];

$percorso = __DIR__ . "/{$cat}/{$file}";
if (!isset($mappaCat[$cat]) || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'html' || !is_file($percorso)) {
    header('Location: index.php');
    exit;
}

$cssVer = filemtime(__DIR__ . '/assets/css/style.css') ?: 0;
$jsVer  = filemtime(__DIR__ . '/assets/js/utils.js') ?: 0;
$fileMtime = filemtime($percorso) ?: 0;
$lastModified = max(
    $fileMtime,
    filemtime(__FILE__) ?: 0,
    filemtime(__DIR__ . '/src/logica.php') ?: 0,
    $cssVer,
    $jsVer
);
inviaCacheHeaders("orario|{$cat}|{$file}|{$fileMtime}", $lastModified);

[$tipo, $prefisso] = $mappaCat[$cat];
$titolo = formattaNome(pathinfo($file, PATHINFO_FILENAME), $tipo);
$html = file_get_contents($percorso);

// Pulizia markup esportato da Orario Facile 10
$html = preg_replace([
    '/<body\b[^>]*>.*?(<table\b)/is',
    '/\[?\s*<a\b[^>]*>\s*\[?Indice tabelle orario\]?\s*<\/a>\s*\]?/i',
    '/<meta\s+(?:name=["\']viewport["\']|charset=)[^>]*>/i',
    '/<title\b[^>]*>.*?<\/title>/is',
], ['<body>$1', '', '', ''], $html);

$html = preg_replace_callback(
    '/<(table|tr|td|th)\b[^>]*>/i',
    fn($m) => preg_replace('/\s+(?:width|height|border|bordercolor|cellspacing|cellpadding|style)=(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $m[0]),
    $html
);

// Reindirizza i link interni della tabella (docenti, classi, aule) verso orario.php
$html = preg_replace_callback(
    '/<a\b[^>]*>/i',
    function ($m) use ($cat, $mappaCat) {
        return preg_replace_callback(
            '/\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i',
            function ($hm) use ($cat, $mappaCat) {
                $rawHref = $hm[1] !== '' ? $hm[1] : ($hm[2] !== '' ? $hm[2] : $hm[3]);
                $href = html_entity_decode(trim($rawHref), ENT_QUOTES, 'UTF-8');

                if (!preg_match('/\.html?(?:[#?].*)?$/i', $href)) {
                    return $hm[0];
                }

                $soloPath = preg_replace('/[#?].*$/', '', $href);
                $targetFile = rawurldecode(basename(str_replace('\\', '/', $soloPath)));
                $targetCat = '';

                if (preg_match('#(?:^|/)(Classi|Docenti|Aule)/[^/]+$#i', $soloPath, $dirMatch)) {
                    foreach (array_keys($mappaCat) as $valida) {
                        if (strcasecmp($valida, $dirMatch[1]) === 0) {
                            $targetCat = $valida;
                            break;
                        }
                    }
                }

                if ($targetCat === '') {
                    $ordineRicerca = array_unique([$cat, ...array_keys($mappaCat)]);
                    foreach ($ordineRicerca as $cartella) {
                        if (is_file(__DIR__ . "/{$cartella}/{$targetFile}")) {
                            $targetCat = $cartella;
                            break;
                        }
                    }
                }

                if ($targetCat === '') {
                    return $hm[0];
                }

                $nuovoUrl = 'orario.php?cat=' . urlencode($targetCat) . '&file=' . rawurlencode($targetFile);
                return 'href="' . e($nuovoUrl) . '"';
            },
            $m[0]
        );
    },
    $html
);

$pageTitle = e("{$tipo} {$titolo} — OnTime");
$headAssets = <<<HTML
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#0e7490">
<title>{$pageTitle}</title>
<link rel="icon" type="image/png" href="assets/img/OnTime.png">
<link rel="apple-touch-icon" href="assets/img/OnTime.png">
<link rel="manifest" href="manifest.webmanifest">
<script>
    document.documentElement.dataset.theme = localStorage.getItem('tema')
        || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
</script>
<link rel="stylesheet" href="assets/css/style.css?v={$cssVer}">
<script src="assets/js/utils.js?v={$jsVer}" defer></script>
HTML;

$favUrl = 'orario.php?cat=' . urlencode($cat) . '&file=' . rawurlencode($file);
$aperturaCard = '<main class="card card-orario">'
    . '<a href="index.php" class="btn-indietro btn-floating-left">'
    . '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9"></path><path d="M9 21v-8h6v8"></path></svg>'
    . 'Torna alla homepage</a>'
    . renderIntestazione()
    . '<div class="titolo-orario-row">'
    . '<h2 class="titolo-orario">' . e($prefisso . $titolo) . '</h2>'
    . '<button type="button" id="fav-toggle" class="fav-btn"'
    . ' data-url="' . e($favUrl) . '"'
    . ' data-label="' . e($titolo) . '"'
    . ' data-tipo="' . e($tipo) . '"'
    . ' aria-pressed="false" title="Salva nei preferiti">'
    . '<span class="fav-star" aria-hidden="true">&#9734;</span>'
    . '<span class="fav-text">Preferito</span>'
    . '</button>'
    . '</div>';

$html = preg_replace(
    ['/<\/head>/i', '/(<body\b[^>]*>)/i', '/(<table\b)/i', '/(<\/table>)/i', '/<\/body>/i'],
    [$headAssets . '</head>', '$1' . $aperturaCard, '<div class="table-scroll">$1', '$1</div>', renderFooter() . '</main></body>'],
    $html,
    1
);

echo $html;