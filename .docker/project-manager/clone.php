<?php

declare(strict_types=1);

/*
 * Clones the repository the journal names into the empty exported folder mounted at /export and prints one RECEIPT line
 * of JSON: the operation, the commit checked out and a diagnostic. Usage: clone.php <operation>; CLONE_URL,
 * CLONE_AUTHORIZATION (a one-clone credential, read by Git from the environment, never its arguments) and ORIGIN_URL.
 */

require __DIR__.'/folder.php';

const STAGE = ROOT.'/.journal-clone';

[, $operationId] = $argv;

$receipt = [
    'operationId' => $operationId,
    'commit' => null,
    'diagnostic' => null,
    'details' => [],
];

try {
    identityOfRoot();
    assertEmptyRoot();
    $failure = cloneIntoStage((string) getenv('CLONE_URL'));

    if ($failure !== null) {
        $receipt['details'] = $failure;

        throw new RuntimeException('clone_failed');
    }

    publishStage();
    git(['remote', 'set-url', 'origin', (string) getenv('ORIGIN_URL')], 'origin_not_set');
    $receipt['commit'] = trim(git(['rev-parse', '--verify', 'HEAD^{commit}'], 'repository_has_no_commit'));
} catch (RuntimeException $failure) {
    removeStage();
    $receipt['diagnostic'] = $failure->getMessage();
}

echo 'RECEIPT '.json_encode($receipt, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE).PHP_EOL;

/**
 * A clone goes only into a folder that holds nothing yet, so it never mixes with or replaces what is there.
 */
function assertEmptyRoot(): void
{
    $entries = array_diff((array) scandir(ROOT), ['.', '..']);

    if ($entries !== []) {
        throw new RuntimeException('export_not_empty');
    }
}

/**
 * Clones into a private folder inside the export, with no submodules, hooks or prompt; the credential reaches Git as a
 * header taken from the environment by name.
 */
function cloneIntoStage(string $url): array|null
{
    $command = [
        'git',
        '--config-env=http.extraHeader=CLONE_AUTHORIZATION',
        '-c',
        'core.hooksPath=/dev/null',
        'clone',
        '--progress',
        '--no-recurse-submodules',
        $url,
        STAGE,
    ];
    $environment = [
        'HOME' => '/tmp',
        'PATH' => '/usr/bin:/bin',
        'GIT_CONFIG_NOSYSTEM' => '1',
        'GIT_TERMINAL_PROMPT' => '0',
        'CLONE_AUTHORIZATION' => (string) getenv('CLONE_AUTHORIZATION'),
    ];
    $process = proc_open($command, [1 => ['file', '/dev/null', 'w'], 2 => ['pipe', 'w']], $pipes, null, $environment);
    $line = '';
    $details = [];

    while (($character = fgetc($pipes[2])) !== false) {
        if ($character === "\r" || $character === "\n") {
            readCloneLine($line, $details);
            $line = '';

            continue;
        }

        if (strlen($line) < 4096) {
            $line .= $character;
        }
    }

    readCloneLine($line, $details);
    fclose($pipes[2]);

    return proc_close($process) === 0 ? null : $details;
}

/** @param list<string> $details */
function readCloneLine(string $line, array &$details): void
{
    if (preg_match('/^Receiving objects:\s+(100|[0-9]{1,2})%.*?\b(\d{1,12}(?:\.\d+)? [KMG]?i?B)\b/', $line, $progress) === 1) {
        echo "PROGRESS {$progress[1]} {$progress[2]}".PHP_EOL;
        flush();

        return;
    }

    if (str_starts_with($line, 'fatal: ') || str_starts_with($line, 'error: ')) {
        $authorization = (string) getenv('CLONE_AUTHORIZATION');
        $safe = str_replace($authorization, '[credential]', $line);
        $safe = (string) preg_replace('~https?://[^\s]+|[a-f0-9]{64}~i', '[redacted]', $safe);
        $details = array_slice([...$details, substr($safe, 0, 256)], -4);
    }
}

/**
 * Moves what the clone wrote into the export itself, the .git folder last, so a checkout is whole only once it is.
 */
function publishStage(): void
{
    $entries = array_values(array_diff((array) scandir(STAGE), ['.', '..', '.git']));

    foreach ([...$entries, '.git'] as $entry) {
        if (! rename(STAGE.'/'.$entry, ROOT.'/'.$entry)) {
            throw new RuntimeException('clone_not_published');
        }
    }

    rmdir(STAGE);
}

function removeStage(): void
{
    if (! is_dir(STAGE) || is_link(STAGE)) {
        return;
    }

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(STAGE, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($files as $file) {
        $file->isDir() && ! $file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }

    rmdir(STAGE);
}

/**
 * @param  list<string>  $arguments
 */
function git(array $arguments, string $diagnostic): string
{
    [$exitCode, $output] = runGit($arguments);

    if ($exitCode !== 0) {
        throw new RuntimeException($diagnostic);
    }

    return $output;
}
