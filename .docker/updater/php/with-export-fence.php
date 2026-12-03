<?php

declare(strict_types=1);

[, $updater, $operation] = $argv;
$file = 'project-exports/start.lock';
$lock = fopen($file, is_file($file) ? 'rb' : 'cb');

if ($lock === false) {
    exit(1);
}

$mode = $operation === 'bind' ? LOCK_EX | LOCK_NB : LOCK_EX;
$waiting = false;
if (! flock($lock, $mode, $waiting)) {
    exit($waiting ? 0 : 1);
}

$command = 'sh '.escapeshellarg($updater).' export-change '.escapeshellarg($operation);
passthru($command, $status);
fclose($lock);
exit($status);
