<?php

declare(strict_types=1);

[, $root, $within, $name, $limit] = $argv;
$directory = realpath($root.$within);

if ($directory === false || ($directory !== $root && ! str_starts_with($directory, $root.'/'))) {
    exit(1);
}

$literalName = escapeshellarg(addcslashes($name, '*?[]\\'));
$command = 'find '.escapeshellarg($directory)
    .' -xdev -maxdepth 6 \( -name ".*" -o -name Library -o -name node_modules -o -name vendor \)'
    .' -prune -o -type d -name '.$literalName.' -print0';
$find = popen($command, 'r');
$hits = [];

while (count($hits) < (int) $limit) {
    $hit = stream_get_line($find, 4096, "\0");

    if ($hit === false) {
        break;
    }

    $hits[] = substr($hit, strlen($root));
}

$status = pclose($find);
echo json_encode(['hits' => $hits, 'ok' => $status === 0 || count($hits) === (int) $limit]);
