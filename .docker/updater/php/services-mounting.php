<?php

declare(strict_types=1);

/*
 * Prints each service that mounts a file or folder of the installation which is among the changed files. The compose
 * configuration comes as JSON on standard input. Arguments: the installation folder and a file that lists the changed
 * paths, relative to that folder.
 */

$root = (string) realpath($argv[1]);
$changed = preg_split('/\s+/', trim((string) file_get_contents($argv[2])), flags: PREG_SPLIT_NO_EMPTY) ?: [];
$configuration = json_decode((string) stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);

foreach ($configuration['services'] as $name => $service) {
    foreach ($service['volumes'] ?? [] as $volume) {
        $source = realpath($volume['source'] ?? '') ?: ($volume['source'] ?? '');

        if (($volume['type'] ?? '') !== 'bind' || ! str_starts_with($source, $root.'/')) {
            continue;
        }

        $mounted = substr($source, strlen($root) + 1);

        if (array_any($changed, fn (string $path) => $path === $mounted || str_starts_with($path, $mounted.'/'))) {
            echo $name."\n";

            break;
        }
    }
}
