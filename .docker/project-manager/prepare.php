<?php

declare(strict_types=1);

/*
 * Prepares or reads back one exported project folder mounted at /export and prints one receipt line: RECEIPT, then
 * JSON with the operation, generation and folder echoed, the folder's identity, the capabilities probed and a
 * diagnostic when the folder cannot be used. Usage: prepare.php <prepare|inspect> <folder> <operation> <generation>
 */

require __DIR__.'/folder.php';

[, $operation, $folderId, $operationId, $generation] = $argv;

$receipt = [
    'operationId' => $operationId,
    'generation' => (int) $generation,
    'folderId' => $folderId,
    'identity' => null,
    'capabilities' => [
        'allowsDirectRead' => false,
        'allowsDirectWrite' => false,
        'allowsLinkedRead' => false,
        'allowsLinkedWrite' => false,
    ],
    'diagnostic' => null,
    'writeDiagnostic' => null,
    'worktreeDiagnostic' => null,
];

try {
    // An operation it does not know reads and writes nothing.
    if (! in_array($operation, ['prepare', 'inspect'], true)) {
        throw new RuntimeException('unknown_operation');
    }

    $receipt['identity'] = identityOfRoot();

    if ($operation === 'prepare') {
        writeMarker($folderId);
    }

    checkMarker($folderId);
    $receipt['capabilities']['allowsDirectRead'] = is_readable(ROOT) && scandir(ROOT) !== false;
    $receipt['writeDiagnostic'] = writeRefusal($operationId);
    $receipt['capabilities']['allowsDirectWrite'] = $receipt['writeDiagnostic'] === null;
    $receipt['worktreeDiagnostic'] = worktreeRefusal();
    $receipt['capabilities']['allowsLinkedRead'] = $receipt['worktreeDiagnostic'] === null;
    $receipt['capabilities']['allowsLinkedWrite'] = $receipt['capabilities']['allowsLinkedRead']
        && $receipt['capabilities']['allowsDirectWrite'];
} catch (RuntimeException $refusal) {
    $receipt['diagnostic'] = $refusal->getMessage();
}

echo 'RECEIPT '.json_encode($receipt, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES).PHP_EOL;

/**
 * Makes .journal and its marker without going through a link; a marker of another folder is never replaced.
 */
function writeMarker(string $folderId): void
{
    if (is_link(MARKER_FOLDER)) {
        throw new RuntimeException('marker_folder_not_a_folder');
    }

    if (! is_dir(MARKER_FOLDER) && ! @mkdir(MARKER_FOLDER, 0770)) {
        throw new RuntimeException('export_not_writable');
    }

    // Exclusive creation fails on any name already there, a link included, so a marker is never written twice.
    $marker = @fopen(MARKER_FILE, 'x');

    if ($marker === false) {
        return;
    }

    fwrite($marker, json_encode(['folder' => $folderId], JSON_THROW_ON_ERROR));
    fclose($marker);
}

/**
 * Why agents cannot have linked worktrees of the folder, or null when they can: a plain Git checkout with its own .git
 * folder, a first commit and no submodules.
 */
function worktreeRefusal(): string|null
{
    if (! is_dir(ROOT.'/.git') || is_link(ROOT.'/.git')) {
        return 'not_a_plain_git_checkout';
    }

    if (file_exists(ROOT.'/.gitmodules')) {
        return 'submodules_not_supported';
    }

    $command = ['git', '-C', ROOT, '-c', 'safe.directory=*', 'rev-parse', '--verify', '--quiet', 'HEAD^{commit}'];
    $environment = ['HOME' => '/tmp', 'PATH' => '/usr/bin:/bin'];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $environment);
    // Git's answer is read before its pipes close, or Git dies writing to a closed pipe and seems to have failed.
    stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    return proc_close($process) === 0 ? null : 'repository_has_no_commit';
}

/**
 * Why the agents' user cannot write the folder directly, or null when it can: a probe file is made, written, made
 * editable and removable by its owner, read back and removed again, and the mask folder stays a plain folder.
 */
function writeRefusal(string $operationId): string|null
{
    // A fresh name per run, so a retried or parallel probe of the same operation never meets another's file.
    $probe = ROOT.'/.journal-write-probe-'.$operationId.'-'.bin2hex(random_bytes(8));
    $file = @fopen($probe, 'x');

    if ($file === false) {
        return 'export_not_writable';
    }

    $written = fwrite($file, 'probe') === 5;
    fclose($file);
    $isOwners = fileowner($probe) === posix_geteuid() && @chmod($probe, 0660);
    $isReadBack = file_get_contents($probe) === 'probe';
    $isRemoved = @unlink($probe);

    if (! $written || ! $isReadBack || ! $isRemoved) {
        return 'write_not_kept';
    }

    if (! $isOwners) {
        return 'write_not_owned_by_agents';
    }

    return is_dir(MARKER_FOLDER) && ! is_link(MARKER_FOLDER) ? null : 'marker_folder_not_a_folder';
}
