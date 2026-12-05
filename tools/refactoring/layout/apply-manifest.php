<?php

declare(strict_types=1);

/*
 * Checks a move manifest against Git and the working tree, previews, rehearses or applies a batch of its rows: class rows
 * through batch-move.php, the rest with git mv. Any skipped, missed or occupied row fails, and the state file lets a
 * resumed batch retry only the rest; it exits 0 for a pass and 1 with the failures.
 *
 *   php tools/refactoring/layout/apply-manifest.php <manifest.json> --dry-run
 *   php tools/refactoring/layout/apply-manifest.php <manifest.json> --rows=<old path prefix> [--rows=…]
 *   php tools/refactoring/layout/apply-manifest.php <manifest.json> --rows=… --rehearse
 *   php tools/refactoring/layout/apply-manifest.php <manifest.json> --root=<tree> --state=<state.json> …
 */

$options = optionsOf(array_slice($argv, 1));
$root = realpath($options['root'] ?? dirname(__DIR__, 3)) ?: exit(failWith(['The tree root does not exist.']));
$manifestPath = $options['manifest'] ?? exit(failWith(['Name a manifest file.']));
$records = json_decode((string) file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);
$statePath = $options['state'] ?? $manifestPath.'.state.json';
$state = is_file($statePath)
    ? json_decode((string) file_get_contents($statePath), true, flags: JSON_THROW_ON_ERROR)
    : [
        'moved' => [],
        'edits' => [],
    ];

if (isset($options['rehearse'])) {
    exit(rehearse($root, $argv));
}

$batch = selectRows($records, $options['rows']);
$failures = admissionFailures($root, $records, $batch, $state);

if ($failures !== []) {
    exit(failWith($failures));
}

if (isset($options['dry-run'])) {
    foreach ($batch as $record) {
        $done = isset($state['moved'][$record['old_path']]) ? ' (moved already)' : '';
        echo "{$record['status']} {$record['old_path']} -> {$record['final_path']}{$done}\n";
    }

    echo 'pass: '.count($records).' rows checked, '.count($batch)." in the batch\n";
    exit(0);
}

$pending = array_values(array_filter(
    $batch,
    fn (array $record) => $record['status'] === 'move' && ! isset($state['moved'][$record['old_path']]),
));
$classRecords = array_values(array_filter($pending, fn (array $record) => $record['kind'] === 'class'));

// Every class of the batch moves in one batch-move.php pass: each file is parsed once and rewritten once for the whole
// rename map, where one move.php run per class read and rewrote every source once per class. Each row is then checked
// on its own below.
if ($classRecords !== []) {
    $before = trackedBlobs($root);
    $listFailure = moveClasses($root, $classRecords);
    $after = trackedBlobs($root);
    recordEdits($state, $before, $after, $classRecords);

    // One hash run and one state write for the whole batch: per row they took minutes on two thousand rows.
    $landed = blobsOf($root, array_values(array_filter(array_column($classRecords, 'final_path'), fn (string $path) => is_file("{$root}/{$path}"))));
    $failures = [];

    foreach ($classRecords as $record) {
        $failure = $listFailure ?? classMoveFailure($root, $record);

        if ($failure === null) {
            $state['moved'][$record['old_path']] = $landed[$record['final_path']] ?? null;
        } else {
            $failures[] = $failure;
        }
    }

    file_put_contents($statePath, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

    if ($failures !== []) {
        exit(failWith([
            ...$failures,
            'The rows moved are kept in '.$statePath.'; make the manifest again before a retry.',
        ]));
    }
}

// The other rows move one after another with git mv, but their edits are tracked and their state written once.
$fileRecords = array_values(array_filter($pending, fn (array $record) => $record['kind'] !== 'class'));

if ($fileRecords !== []) {
    $before = trackedBlobs($root);
    $failures = array_values(array_filter(array_map(fn (array $record) => moveFile($root, $record), $fileRecords)));
    $after = trackedBlobs($root);
    recordEdits($state, $before, $after, $fileRecords);
    $landed = blobsOf($root, array_values(array_filter(array_column($fileRecords, 'final_path'), fn (string $path) => is_file("{$root}/{$path}"))));

    foreach ($fileRecords as $record) {
        if (isset($landed[$record['final_path']]) && ! file_exists("{$root}/{$record['old_path']}")) {
            $state['moved'][$record['old_path']] = $landed[$record['final_path']];
        }
    }

    file_put_contents($statePath, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

    if ($failures !== []) {
        exit(failWith([
            ...$failures,
            'The rows moved are kept in '.$statePath.'; make the manifest again before a retry.',
        ]));
    }
}

echo 'pass: '.count($batch)." rows applied\n";
exit(0);

/**
 * Every reason the batch may not start: a stale or changed source, an occupied or clashing destination, a reserved
 * name used twice, or an edit to a file the state does not account for.
 *
 * @param  list<array<string, mixed>>  $records
 * @param  list<array<string, mixed>>  $batch
 * @param  array{moved: array<string, string>, edits: array<string, array<string, string|null>>}  $state
 * @return list<string>
 */
function admissionFailures(string $root, array $records, array $batch, array $state): array
{
    if ($records === []) {
        return ['The manifest has no rows.'];
    }

    $failures = [];
    $moving = [];
    $current = blobsOf($root, array_column($batch, 'old_path'));

    foreach ($records as $record) {
        if ($record['status'] === 'move' && ! isset($state['moved'][$record['old_path']])) {
            $moving[$record['old_path']] = true;
        }
    }

    foreach ($state['edits'] as $file => $edit) {
        if (blobOf($root, $file) !== $edit['result']) {
            $failures[] = "{$file} changed after the move of {$edit['move']} edited it, and no move recorded that change.";
        }
    }

    foreach ($state['moved'] as $old => $blob) {
        $record = rowOf($records, $old);

        if ($record !== null && blobOf($root, $record['final_path']) !== $blob) {
            $failures[] = "{$record['final_path']} is not the file the move of {$old} left there.";
        }
    }

    foreach ($batch as $record) {
        if (isset($state['moved'][$record['old_path']])) {
            continue;
        }

        $blob = $current[$record['old_path']] ?? null;

        if ($blob === null) {
            $failures[] = "{$record['old_path']} is missing, so its row cannot move it.";
        } elseif ($blob !== $record['blob']) {
            $failures[] = "{$record['old_path']} changed since the manifest was made (stale row): make the manifest again.";
        }

        $destination = $record['final_path'];

        if ($record['status'] === 'move' && file_exists("{$root}/{$destination}") && ! isset($moving[$destination])) {
            $failures[] = "{$destination} is occupied, so {$record['old_path']} cannot move there.";
        }
    }

    $paths = [];
    $classes = [];
    $migrations = [];

    foreach ($records as $record) {
        $paths[strtolower($record['final_path'])][] = $record['old_path'];

        if ($record['final_class'] !== null) {
            $classes[strtolower($record['final_class'])][] = $record['old_path'];
        }

        if ($record['kind'] === 'anonymous migration') {
            $migrations[basename($record['final_path'])][] = $record['old_path'];
        }
    }

    $arrived = array_flip(array_map(fn (string $old) => rowOf($records, $old)['final_path'] ?? '', array_keys($state['moved'])));

    foreach (existingFiles($root) as $file) {
        if (! rowOf($records, $file) && ! isset($arrived[$file]) && isset($paths[strtolower($file)])) {
            $paths[strtolower($file)][] = $file;
        }
    }

    foreach ([
        $paths,
        $classes,
    ] as $names) {
        foreach ($names as $name => $sources) {
            if (count($sources) > 1) {
                $failures[] = "{$name} would be the destination of ".implode(' and ', $sources).' (case-folded clash).';
            }
        }
    }

    foreach ($migrations as $basename => $sources) {
        if (count($sources) > 1) {
            $failures[] = "The migration basename {$basename} is reserved twice: ".implode(' and ', $sources).'.';
        }
    }

    return $failures;
}

/**
 * Moves every class row in one batch-move.php pass over the tree; a failure of that pass fails the batch.
 *
 * @param  list<array<string, mixed>>  $records
 */
function moveClasses(string $root, array $records): string|null
{
    $list = (string) tempnam(sys_get_temp_dir(), 'layout-moves-');
    file_put_contents($list, implode("\n", array_map(
        fn (array $record) => "{$record['old_class']} {$record['final_class']} {$record['old_path']} {$record['final_path']}",
        $records,
    ))."\n");
    $command = [
        PHP_BINARY,
        __DIR__.'/batch-move.php',
        $list,
        "--root={$root}",
    ];
    exec(implode(' ', array_map('escapeshellarg', $command)).' 2>&1', $output, $exit);
    unlink($list);
    echo implode("\n", $output)."\n";

    if ($exit === 0) {
        return null;
    }

    return 'batch-move.php failed on the batch: '.implode(' ', array_slice($output, -8));
}

/**
 * The edits one move made to files other than the moved ones, kept so a resumed batch can notify them from edits
 * nobody recorded.
 *
 * @param  array<string, mixed>  $state
 * @param  array<string, string>  $before
 * @param  array<string, string>  $after
 * @param  list<array<string, mixed>>  $records
 */
function recordEdits(array &$state, array $before, array $after, array $records): void
{
    $moved = [
        ...array_column($records, 'old_path'),
        ...array_column($records, 'final_path'),
    ];

    foreach (array_keys($after + $before) as $file) {
        if (($before[$file] ?? null) !== ($after[$file] ?? null) && ! in_array($file, $moved, true)) {
            $state['edits'][$file] = [
                'prior' => $before[$file] ?? null,
                'result' => $after[$file] ?? null,
                'move' => 'batch',
            ];
        }
    }
}

/**
 * Why a class row did not land: its file is still at the old place or missing at the new one.
 *
 * @param  array<string, mixed>  $record
 */
function classMoveFailure(string $root, array $record): string|null
{
    if (file_exists("{$root}/{$record['old_path']}") || ! file_exists("{$root}/{$record['final_path']}")) {
        return "batch-move.php did not move {$record['old_class']} to {$record['final_path']}.";
    }

    // batch-move.php has already searched every PHP file for the old names of the whole batch at once.
    return null;
}

/**
 * Moves one file that is no class with git mv, then rewrites its old path in the files its row lists.
 *
 * @param  array<string, mixed>  $record
 */
function moveFile(string $root, array $record): string|null
{
    $folder = dirname("{$root}/{$record['final_path']}");

    if (! is_dir($folder) && ! mkdir($folder, 0777, true)) {
        return "The folder of {$record['final_path']} could not be made.";
    }

    exec('cd '.escapeshellarg($root).' && git mv '.escapeshellarg($record['old_path']).' '.escapeshellarg($record['final_path']).' 2>&1', $output, $exit);

    if ($exit !== 0) {
        return "git mv refused {$record['old_path']}: ".implode(' ', $output);
    }

    foreach ($record['literal_references'] ?? [] as $file) {
        $text = (string) file_get_contents("{$root}/{$file}");

        if (! str_contains($text, $record['old_path'])) {
            return "{$file} was listed as naming {$record['old_path']}, but does not.";
        }

        file_put_contents("{$root}/{$file}", str_replace($record['old_path'], $record['final_path'], $text));
    }

    return null;
}

/**
 * Applies the same batch in a throwaway checkout of HEAD and reports what it would do, leaving the tree alone.
 *
 * @param  list<string>  $argv
 */
function rehearse(string $root, array $argv): int
{
    $checkout = sys_get_temp_dir().'/layout-rehearsal-'.bin2hex(random_bytes(4));
    exec('cd '.escapeshellarg($root).' && git worktree add --detach '.escapeshellarg($checkout).' HEAD 2>&1', $output, $exit);

    if ($exit !== 0) {
        return failWith(['The rehearsal checkout could not be made: '.implode(' ', $output)]);
    }

    $arguments = array_filter(array_slice($argv, 1), fn (string $argument) => $argument !== '--rehearse' && ! str_starts_with($argument, '--root=') && ! str_starts_with($argument, '--state='));
    $command = [
        PHP_BINARY,
        __FILE__,
        ...$arguments,
        '--root='.$checkout,
        '--state='.$checkout.'/rehearsal-state.json',
    ];
    passthru(implode(' ', array_map('escapeshellarg', $command)), $result);
    exec('cd '.escapeshellarg($root).' && git worktree remove --force '.escapeshellarg($checkout));

    return $result;
}

/**
 * @param  list<array<string, mixed>>  $records
 * @param  list<string>  $selectors
 * @return list<array<string, mixed>>
 */
function selectRows(array $records, array $selectors): array
{
    if ($selectors === []) {
        return $records;
    }

    return array_values(array_filter($records, function (array $record) use ($selectors): bool {
        foreach ($selectors as $selector) {
            if (str_starts_with($record['old_path'], $selector)) {
                return true;
            }
        }

        return false;
    }));
}

/**
 * @param  list<array<string, mixed>>  $records
 * @return array<string, mixed>|null
 */
function rowOf(array $records, string $oldPath): array|null
{
    static $index = null;
    $index ??= array_column($records, null, 'old_path');

    return $index[$oldPath] ?? null;
}

/**
 * @return array<string, string>
 */
function trackedBlobs(string $root): array
{
    // The index already knows the blob of every file Git has not seen change, so only the changed and new files are
    // hashed: hashing the whole tree twice a row made a batch take an hour.
    $blobs = [];

    foreach (array_filter(explode("\n", (string) shell_exec('cd '.escapeshellarg($root).' && git ls-files -s'))) as $line) {
        [$meta, $file] = explode("\t", $line, 2);
        $blobs[$file] = explode(' ', $meta)[1];
    }

    $changed = (string) shell_exec('cd '.escapeshellarg($root).' && git ls-files -m -o -d --exclude-standard 2>/dev/null');
    $files = array_values(array_unique(array_filter(explode("\n", $changed))));

    foreach ($files as $file) {
        unset($blobs[$file]);
    }

    return [
        ...$blobs,
        ...blobsOf($root, array_values(array_filter($files, fn (string $file) => is_file("{$root}/{$file}")))),
    ];
}

/**
 * @return list<string>
 */
function existingFiles(string $root): array
{
    return array_values(array_filter(explode("\n", (string) shell_exec('cd '.escapeshellarg($root).' && git ls-files'))));
}

function blobOf(string $root, string $file): string|null
{
    return blobsOf($root, [$file])[$file] ?? null;
}

/**
 * The blob each file has now, hashed by one git process for all of them.
 *
 * @param  list<string>  $files
 * @return array<string, string>
 */
function blobsOf(string $root, array $files): array
{
    $present = array_values(array_filter($files, fn (string $file) => is_file("{$root}/{$file}")));
    // The paths go through a file: writing them all to git's input before reading its answers fills both pipes.
    $list = (string) tempnam(sys_get_temp_dir(), 'layout-paths-');
    file_put_contents($list, implode("\n", $present)."\n");
    $hashes = explode("\n", trim((string) shell_exec(
        'cd '.escapeshellarg($root).' && git hash-object --stdin-paths < '.escapeshellarg($list),
    )));
    unlink($list);

    if ($present === []) {
        return [];
    }

    return array_combine($present, $hashes);
}

/**
 * @param  list<string>  $arguments
 * @return array{manifest?: string, root?: string, state?: string, rows: list<string>, dry-run?: true, rehearse?: true}
 */
function optionsOf(array $arguments): array
{
    $options = ['rows' => []];

    foreach ($arguments as $argument) {
        if (str_starts_with($argument, '--rows=')) {
            $options['rows'][] = substr($argument, strlen('--rows='));
        } elseif (preg_match('/^--(root|state)=(.+)$/', $argument, $match) === 1) {
            $options[$match[1]] = $match[2];
        } elseif ($argument === '--dry-run' || $argument === '--rehearse') {
            $options[substr($argument, 2)] = true;
        } else {
            $options['manifest'] = $argument;
        }
    }

    return $options;
}

/**
 * @param  list<string>  $failures
 */
function failWith(array $failures): int
{
    fwrite(STDERR, 'fail: '.count($failures)." problems\n");

    foreach ($failures as $failure) {
        fwrite(STDERR, "- {$failure}\n");
    }

    return 1;
}
