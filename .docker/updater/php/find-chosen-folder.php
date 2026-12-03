<?php

declare(strict_types=1);

const RESULT_LIMIT = 20;
const SEARCH_SECONDS = 60;
const CUTOFF_SECONDS = 180;

$directory = 'project-exports';
$requestFile = "$directory/folder-search.request.json";
$resultFile = "$directory/folder-search.result.json";

if (! is_file($requestFile)) {
    exit(0);
}

$request = json_decode((string) file_get_contents($requestFile), true);
$previous = is_file($resultFile) ? json_decode((string) file_get_contents($resultFile), true) : [];
$id = $request['id'] ?? '';
$requestedAt = (int) ($request['requestedAt'] ?? 0);

if ($id === '' || ($previous['id'] ?? '') === $id || time() >= $requestedAt + CUTOFF_SECONDS) {
    exit(0);
}

file_put_contents("$directory/folder-search.started.next", $id);
rename("$directory/folder-search.started.next", "$directory/folder-search.started");
$deadline = time() + SEARCH_SECONDS;
$home = getenv('JOURNAL_HOME') ?: dirname((string) getenv('JOURNAL_ROOT'));
$roots = explode(':', getenv('PROJECT_SEARCH_ROOTS') ?: $home);
$paths = [];
$failedRoots = [];
$shouldNarrow = false;

foreach (array_unique($roots) as $root) {
    $root = rtrim($root, '/');
    if (! str_starts_with($root, '/') || str_contains($root, ',')) {
        $failedRoots[] = $root;

        continue;
    }

    $remaining = $deadline - time();
    if ($remaining <= 0 || count($paths) > RESULT_LIMIT) {
        $shouldNarrow = true;

        break;
    }

    $within = (string) $request['within'];
    if ($within !== '' && $within !== $root && ! str_starts_with($within, $root.'/')) {
        continue;
    }

    $relative = $within === '' ? '' : substr($within, strlen($root));
    $command = [
        'docker', 'run', '--rm', '--network', 'none', '--read-only',
        '--mount', "type=bind,source=$root,target=/search,readonly",
        '--mount', 'type=bind,source='.__DIR__.'/find-folder-under-root.php,target=/find-folder.php,readonly',
        'php:8.4.1-cli-alpine3.21', 'timeout', (string) $remaining,
        'php', '/find-folder.php', '/search', $relative, (string) $request['name'],
        (string) (RESULT_LIMIT + 1 - count($paths)),
    ];

    $process = proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => STDERR], $pipes);
    if (! is_resource($process)) {
        $failedRoots[] = $root;

        continue;
    }

    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $exitCode = proc_close($process);
    $answer = json_decode($output, true);

    if ($exitCode !== 0 || ! ($answer['ok'] ?? false)) {
        $failedRoots[] = $root;
    }

    if (time() >= $deadline) {
        $shouldNarrow = true;
    }

    foreach ($answer['hits'] ?? [] as $hit) {
        $path = $root.$hit;
        if (preg_match('/[\x00-\x1f\x7f]/', $path) !== 1) {
            $paths[] = $path;
        }
    }

    $paths = array_values(array_unique($paths));
}

$shouldNarrow = $shouldNarrow || count($paths) > RESULT_LIMIT;
sort($paths, SORT_STRING);
file_put_contents("$resultFile.next", json_encode([
    'id' => $id,
    'paths' => array_slice($paths, 0, RESULT_LIMIT),
    'failedRoots' => $failedRoots,
    'shouldNarrow' => $shouldNarrow,
], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
rename("$resultFile.next", $resultFile);
