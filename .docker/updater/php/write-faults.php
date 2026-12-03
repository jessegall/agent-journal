<?php

declare(strict_types=1);

/*
 * Publishes the supervisor's final observation as storage/installation/faults.json, version 1, replaced whole so the
 * journal never reads half of one; a probe that fails leaves the previous file in place. Arguments: the compose
 * configuration file, the container list file, the inspected containers file, the supervisor's state folder and its
 * tries.
 */

require __DIR__.'/service-status.php';

$snapshot = [
    'version' => 1,
    'observedAt' => utcText(new DateTimeImmutable('now', new DateTimeZone('UTC'))),
    'services' => readServices($argv[1], $argv[2], $argv[3], $argv[4], (int) $argv[5]),
];
$target = 'storage/installation/faults.json';
file_put_contents("{$target}.next", json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)."\n");
rename("{$target}.next", $target);
