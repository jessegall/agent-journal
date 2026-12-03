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
];

try {
    identityOfRoot();
    assertEmptyRoot();
    cloneIntoStage((string) getenv('CLONE_URL'));
    publishStage();
    git(['remote', 'set-url', 'origin', (string) getenv('ORIGIN_URL')], 'origin_not_set');
    $receipt['commit'] = trim(git(['rev-parse', '--verify', 'HEAD^{commit}'], 'repository_has_no_commit'));
} catch (RuntimeException $failure) {
    removeStage();
    $receipt['diagnostic'] = $failure->getMessage();
}

echo 'RECEIPT '.json_encode($receipt, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES).PHP_EOL;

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
function cloneIntoStage(string $url): void
{
    $command = [
        'git',
        '--config-env=http.extraHeader=CLONE_AUTHORIZATION',
        '-c',
        'core.hooksPath=/dev/null',
        'clone',
        '--quiet',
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
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $environment);
    stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    if (proc_close($process) !== 0) {
        throw new RuntimeException('clone_failed');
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
