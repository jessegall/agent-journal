<?php

declare(strict_types=1);

/*
 * What the manager scripts share: where the exported folder is mounted, its identity, the check of its marker and Git.
 */

define('ROOT', getenv('EXPORT_ROOT') ?: '/export');
const MARKER_FOLDER = ROOT.'/.journal';
const MARKER_FILE = MARKER_FOLDER.'/folder.json';

function identityOfRoot(): string
{
    if (! file_exists(ROOT) && ! is_link(ROOT)) {
        throw new RuntimeException('export_missing');
    }

    if (is_link(ROOT) || ! is_dir(ROOT)) {
        throw new RuntimeException('export_not_a_folder');
    }

    $root = lstat(ROOT);

    return $root['dev'].':'.$root['ino'];
}

function checkMarker(string $folderId): void
{
    if (is_link(MARKER_FOLDER) || is_link(MARKER_FILE)) {
        throw new RuntimeException('marker_folder_not_a_folder');
    }

    if (! is_file(MARKER_FILE)) {
        throw new RuntimeException('marker_missing');
    }

    $marker = json_decode((string) file_get_contents(MARKER_FILE), true);

    if (! is_array($marker)) {
        throw new RuntimeException('marker_unreadable');
    }

    if (($marker['folder'] ?? null) !== $folderId) {
        throw new RuntimeException('marker_of_another_folder');
    }
}

/**
 * Runs Git on the repository with no configuration of the machine, no hooks and no file system monitor, and gives
 * back its exit code and output.
 *
 * @param  list<string>  $arguments
 * @return array{int, string}
 */
function runGit(array $arguments): array
{
    $command = [
        'git',
        '-C',
        ROOT,
        '-c',
        'core.hooksPath=/dev/null',
        '-c',
        'core.fsmonitor=false',
        '-c',
        'safe.directory=*',
        ...$arguments,
    ];
    $environment = ['HOME' => '/tmp', 'PATH' => '/usr/bin:/bin', 'GIT_CONFIG_NOSYSTEM' => '1', 'GIT_TERMINAL_PROMPT' => '0'];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $environment);
    $output = stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    return [proc_close($process), (string) $output];
}
