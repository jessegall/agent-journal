<?php

declare(strict_types=1);

/*
 * Prepares or reads back one exported project folder mounted at /export and prints one receipt line: RECEIPT, then
 * JSON with the operation, generation and folder echoed, the folder's identity, the capabilities probed and a
 * diagnostic when the folder cannot be used. Usage: prepare.php <prepare|inspect> <folder> <operation> <generation>
 */

const ROOT = '/export';
const MARKER_FOLDER = ROOT.'/.journal';
const MARKER_FILE = MARKER_FOLDER.'/folder.json';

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
];

try {
    $receipt['identity'] = identityOfRoot();

    if ($operation === 'prepare') {
        writeMarker($folderId);
    }

    checkMarker($folderId);
    $receipt['capabilities']['allowsDirectRead'] = is_readable(ROOT) && scandir(ROOT) !== false;
    $receipt['writeDiagnostic'] = writeRefusal($operationId);
    $receipt['capabilities']['allowsDirectWrite'] = $receipt['writeDiagnostic'] === null;
} catch (RuntimeException $refusal) {
    $receipt['diagnostic'] = $refusal->getMessage();
}

echo 'RECEIPT '.json_encode($receipt, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES).PHP_EOL;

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
 * Why the agents' user cannot write the folder directly, or null when it can: a probe file is made, written, made
 * editable and removable by its owner, read back and removed again, and the mask folder stays a plain folder.
 */
function writeRefusal(string $operationId): string|null
{
    $probe = ROOT.'/.journal-write-probe-'.$operationId;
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
