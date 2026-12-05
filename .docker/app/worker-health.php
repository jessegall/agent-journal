<?php

declare(strict_types=1);

$path = getenv('JOURNAL_WORKER_HEARTBEAT');

if ($path === false || ! is_file($path)) {
    exit(1);
}

$recorded = filemtime($path);
$age = $recorded === false ? PHP_INT_MAX : time() - $recorded;

exit($age >= 0 && $age <= (int) $argv[1] ? 0 : 1);
