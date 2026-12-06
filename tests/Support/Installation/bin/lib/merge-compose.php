<?php

declare(strict_types=1);

if (! isset($argv[1], $argv[2])) {
    exit(1);
}

$configJson = file_get_contents($argv[1]);
$overrideJson = file_get_contents($argv[2]);

if ($configJson === false || $overrideJson === false) {
    exit(1);
}

$config = json_decode($configJson, true, flags: JSON_THROW_ON_ERROR);
$override = json_decode($overrideJson, true, flags: JSON_THROW_ON_ERROR);
$config['services']['agent-docker']['volumes'] = array_map(
    static fn (array $mount) => array_replace($mount, ['source' => str_replace('$$', '$', $mount['source'])]),
    $override['services']['agent-docker']['volumes'],
);

echo json_encode($config, JSON_THROW_ON_ERROR), "\n";
