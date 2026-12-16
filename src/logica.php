<?php

function e(mixed $val): string
{
    return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
}

function nomeIndirizzo(string $codice): string
{
    $mappa = [
        'fm'  => 'Amministrazione, Finanza e Marketing',
        'sia' => 'Sistemi Informativi Aziendali',
        'b'   => 'Biotecnologie Sanitarie',
        'i'   => 'Informatica e Telecomunicazioni',
        'e'   => 'Elettrotecnica ed Elettronica',
    ];

    $chiave = mb_strtolower($codice, 'UTF-8');
    return $mappa[$chiave] ?? strtoupper($codice);
}

function analizzaClasse(string $label): array
{
    if (preg_match('/^([1-5])ª?\s*([a-z]+)$/iu', trim($label), $m)) {
        $anno = $m[1];
        $suffisso = mb_strtolower($m[2], 'UTF-8');

        $codiciNoti = ['fm', 'sia','b', 'i', 'e'];
        $codice = in_array($suffisso, $codiciNoti, true)
            ? $suffisso
            : mb_substr($suffisso, 1, null, 'UTF-8');

        return [
            'anno'   => $anno,
            'gruppo' => $codice !== '' ? nomeIndirizzo($codice) : 'Altre classi',
        ];
    }

    return ['anno' => '', 'gruppo' => 'Altre classi'];
}

function analizzaAula(string $label): array
{
    $testo = trim($label);

    if (preg_match('/^palestr/iu', $testo)) {
        return ['tipoAula' => 'Palestra', 'piano' => '', 'gruppo' => 'Palestre'];
    }

    if (preg_match('/\blab\b|\blaboratori/iu', $testo)) {
        return ['tipoAula' => 'Laboratorio', 'piano' => '', 'gruppo' => 'Laboratori'];
    }

    if (preg_match('/^P(T|[1-9])\b/i', $testo, $m)) {
        $cod = strtoupper($m[1]);
        $nomePiano = match ($cod) {
            'T' => 'Piano Terra',
            '1' => 'Primo Piano',
            '2' => 'Secondo Piano',
            '3' => 'Terzo Piano',
            default => "Piano {$cod}",
        };

        return ['tipoAula' => 'Aula', 'piano' => $nomePiano, 'gruppo' => $nomePiano];
    }

    return ['tipoAula' => 'Aula', 'piano' => '', 'gruppo' => 'Altre aule'];
}

function formattaNome(string $nome, string $tipo): string
{
    $pulito = trim(str_replace('_', ' ', $nome));
    $pulito = preg_replace('/^.*\bOrario\s+/iu', '', $pulito);
    $pulito = preg_replace('/\.{2,}$/', '.', $pulito);

    return match ($tipo) {
        'Classe' => preg_replace_callback(
            '/^([1-5])\s*([a-z]+.*)$/iu',
            fn($m) => $m[1] . 'ª ' . ucfirst($m[2]),
            $pulito
        ),
        'Aula' => preg_replace('/^(P[T1-9])\s*-?\s*(\d+)$/i', '$1 - $2', $pulito),
        default => $pulito,
    };
}

function caricaCategoria(string $cartella, string $tipo): array
{
    $dir = __DIR__ . "/../{$cartella}";
    $dirMtime = @filemtime($dir) ?: 0;
    $tmpDir = sys_get_temp_dir();
    $cacheFile = null;

    if ($dirMtime > 0 && $tmpDir !== '' && @is_writable($tmpDir)) {
        $chiave = md5(realpath($dir) . '|' . $tipo . '|' . $dirMtime . '|' . (@filemtime(__FILE__) ?: 0));
        $cacheFile = rtrim($tmpDir, '/\\') . DIRECTORY_SEPARATOR . "orario_cat_{$chiave}.json";
        if (is_file($cacheFile)) {
            $cached = @json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($cached)) {
                return $cached;
            }
        }
    }

    $files = glob("{$dir}/*.html") ?: [];
    $lista = [];

    foreach ($files as $file) {
        $base = pathinfo($file, PATHINFO_FILENAME);
        $label = formattaNome($base, $tipo);
        $meta = match ($tipo) {
            'Classe' => analizzaClasse($label),
            'Aula'   => analizzaAula($label),
            default  => ['gruppo' => ''],
        };

        $extraSearch = implode(' ', array_filter([
            $meta['gruppo'] ?? '',
            $meta['tipoAula'] ?? '',
            $meta['piano'] ?? '',
        ]));

        $lista[] = [
            'label'    => $label,
            'anno'     => $meta['anno'] ?? '',
            'gruppo'   => $meta['gruppo'] ?? '',
            'tipoAula' => $meta['tipoAula'] ?? '',
            'piano'    => $meta['piano'] ?? '',
            'search'   => mb_strtolower(trim("{$label} {$base} {$extraSearch}"), 'UTF-8'),
            'url'      => 'orario.php?cat=' . urlencode($cartella) . '&file=' . urlencode(basename($file)),
        ];
    }

    usort($lista, fn($a, $b) => strnatcasecmp($a['label'], $b['label']));

    if ($cacheFile !== null) {
        $tmpFile = $cacheFile . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmpFile, json_encode($lista, JSON_UNESCAPED_UNICODE), LOCK_EX) !== false) {
            @rename($tmpFile, $cacheFile);
        } else {
            @unlink($tmpFile);
        }
    }

    return $lista;
}

function inviaCacheHeaders(string $etagSeed, int $lastModified): void
{
    if (headers_sent()) {
        return;
    }

    $etag = '"' . md5($etagSeed . '|' . $lastModified) . '"';
    header('Cache-Control: public, max-age=60, must-revalidate');
    header('ETag: ' . $etag);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $lastModified) . ' GMT');

    $ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
    $ifModifiedSince = $_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '';

    if ($ifNoneMatch !== '' && trim($ifNoneMatch) === $etag) {
        http_response_code(304);
        exit;
    }

    if ($ifNoneMatch === '' && $ifModifiedSince !== '') {
        $since = strtotime($ifModifiedSince);
        if ($since !== false && $since >= $lastModified) {
            http_response_code(304);
            exit;
        }
    }
}

function renderIntestazione(): string
{
    return <<<HTML
    <button type="button" id="theme-toggle" class="theme-btn btn-floating" aria-label="Cambia tema">
        <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
        <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
    </button>
    <header class="card-header">
        <a href="https://itdimaggio.edu.it/" target="_blank" rel="noopener noreferrer" class="logo-link" title="Visita il sito dell'I.T.E.T. Luigi Di Maggio">
            <img src="assets/img/logo.png" alt="Logo I.T.E.T. Luigi Di Maggio" class="logo" width="1251" height="511">
        </a>
        <h1>Orario Scolastico</h1>
        <p class="sottotitolo">Istituto Tecnico Economico Tecnologico "Luigi Di Maggio" — San Giovanni Rotondo</p>
        <span class="badge-anno">Anno Scolastico 2026/2027</span>
    </header>
    HTML;
}

function renderFooter(): string
{
    $ver = trim((string) @file_get_contents(__DIR__ . '/version.txt'));
    $versione = e($ver !== '' ? $ver : 'v3.1.1');

    return <<<HTML
    <footer class="app-footer">
        <div class="app-brand">
            <img src="assets/img/OnTime.png" alt="OnTime" width="32" height="32">
            <span><strong>OnTime</strong> {$versione}</span>
        </div>
        <a href="https://github.com/ferdy07-git/Orario-scolastico-itet-dimaggio" target="_blank" rel="noopener noreferrer" class="app-github">GitHub</a>
    </footer>
    HTML;
}