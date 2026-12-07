<?php

declare(strict_types=1);

use Tests\Architecture\Support\CommandParameterOrder;
use Tests\Architecture\Support\CommandParameterRewriter;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Fixes what CommandParameterOrderTest finds: orders each command's promoted parameters and moves its callers with
 * them. Usage: php tools/refactoring/command-parameters.php [--write].
 */
$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';

$write = $argv === [
    $argv[0],
    '--write',
];

if (! $write && count($argv) !== 1) {
    fwrite(STDERR, "Usage: php tools/refactoring/command-parameters.php [--write]\n");
    exit(2);
}

$paths = DomainFileReader::in([$root.'/app', $root.'/domain', $root.'/tests']);
$orders = [];
$declarations = [];

foreach ($paths as $path) {
    if (str_starts_with($path, $root.'/tests/Fixtures/')) {
        continue;
    }

    $file = ParsedFile::fromPath($path);

    if (! str_contains($file->code, '__construct')) {
        continue;
    }

    $constructors = CommandParameterOrder::unorderedConstructors($file);

    if ($constructors !== []) {
        $declarations[$path] = $constructors;
        $orders += $constructors;
    }
}

$rewriter = new CommandParameterRewriter($orders);
$changes = [];

foreach ($orders === [] ? [] : $paths as $path) {
    $file = ParsedFile::fromPath($path);
    $constructors = $declarations[$path] ?? [];

    if ($constructors === [] && ! str_contains(strtolower($file->code), 'new')) {
        continue;
    }

    $code = $rewriter->rewrite($file, $constructors);

    if ($code !== $file->code) {
        $changes[$path] = $code;
    }
}

foreach ($changes as $path => $code) {
    if ($write && file_put_contents($path, $code) === false) {
        throw new RuntimeException("Cannot write {$path}.");
    }

    fwrite(STDOUT, substr($path, strlen($root) + 1)."\n");
}

fwrite(STDOUT, count($changes).($write ? " files updated.\n" : " files need changes.\n"));
exit($write || $changes === [] ? 0 : 1);
