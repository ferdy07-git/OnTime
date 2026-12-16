<?php
require_once __DIR__ . '/src/logica.php';

$cat  = $_GET['cat'] ?? '';
$file = basename($_GET['file'] ?? '');
$mappaCat = [
    'Classi'  => ['Classe',  'ORARIO CLASSE '],
    'Docenti' => ['Docente', 'ORARIO DOCENTE '],
    'Aule'    => ['Aula',    'OCCUPAZIONE '],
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
    '/<meta\s+name=["\']viewport["\'][^>]*>/i',
], ['<body>$1', '', ''], $html);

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