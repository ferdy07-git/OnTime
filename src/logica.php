<?php

function e(mixed $val): string
{
    return htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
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
        'Aula' => preg_replace('/^(P[T12])\s*-?\s*(\d+)$/i', '$1 - $2', $pulito),
        default => $pulito,
    };
}

function caricaCategoria(string $cartella, string $tipo): array
{
    $files = glob(__DIR__ . "/../{$cartella}/*.html") ?: [];
    $lista = [];

    foreach ($files as $file) {
        $base = pathinfo($file, PATHINFO_FILENAME);
        $label = formattaNome($base, $tipo);

        $lista[] = [
            'label'  => $label,
            'search' => mb_strtolower("{$label} {$base}", 'UTF-8'),
            'url'    => 'orario.php?cat=' . urlencode($cartella) . '&file=' . urlencode(basename($file)),
        ];
    }

    usort($lista, fn($a, $b) => strnatcasecmp($a['label'], $b['label']));
    return $lista;
}

$classi  = caricaCategoria('Classi', 'Classe');
$docenti = caricaCategoria('Docenti', 'Docente');
$aule    = caricaCategoria('Aule', 'Aula');