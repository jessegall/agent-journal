<?php

declare(strict_types=1);

use Tests\Support\ToolAnswers\RecordedAnswers;

/*
 * Runs the tests of the tools and writes what each tool gives back in the resources/tool-answers.json of its owner, for
 * its page in the help. With paths it records those tests alone and keeps the other tools as they are.
 *
 *   composer tools:answers
 *   composer tools:answers -- domain/Tasks/tests/Mcp
 */
$root = dirname(__DIR__, 2);

require $root.'/vendor/autoload.php';

$paths = array_slice($_SERVER['argv'] ?? [], 1);
$folders = [...glob("{$root}/domain/*/tests/Mcp"), ...glob("{$root}/domain/Core/*/tests/Mcp"), "{$root}/tests/Mcp", "{$root}/tests/Engine/Records"];
$tested = $paths === [] ? array_map(fn (string $folder): string => substr($folder, strlen($root) + 1), $folders) : $paths;

array_map(unlink(...), glob(RecordedAnswers::FOLDER.'/*.json') ?: []);
putenv(RecordedAnswers::RECORDS.'=1');
passthru('php '.escapeshellarg(__DIR__.'/run-tests.php').' '.implode(' ', array_map(escapeshellarg(...), $tested)), $exitCode);

$answers = [];

foreach (glob(RecordedAnswers::FOLDER.'/*.json') ?: [] as $path) {
    $recorded = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    $answers[$recorded['file']][basename($path, '.json')] = $recorded['schema'];
}

foreach ($answers as $file => $ofTools) {
    $kept = $paths !== [] && is_file($file) ? json_decode((string) file_get_contents($file), true)['answers'] : [];
    $all = [...$kept, ...$ofTools];

    ksort($all);

    $json = json_encode(['answers' => $all], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if (! is_dir(dirname($file))) {
        mkdir(dirname($file), recursive: true);
    }

    file_put_contents($file, $json."\n");
    echo substr($file, strlen($root) + 1).': '.count($ofTools)." tools\n";
}

exit($exitCode);
