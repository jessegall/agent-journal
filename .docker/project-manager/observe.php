<?php

declare(strict_types=1);

/*
 * Reads, and never changes, the Git commit and branch of the exported folder mounted at its machine path, or of a
 * checkout inside it, and prints one receipt line: RECEIPT, then JSON with the operation, commit, branch and a
 * diagnostic. A folder with no Git repository has neither. Usage: observe.php <operation> [relative path]
 */

require __DIR__.'/folder.php';

[, $operationId] = $argv;
$relativePath = $argv[2] ?? '';

$receipt = ['operationId' => $operationId, 'commit' => null, 'branch' => null, 'diagnostic' => null];

try {
    $checkout = $relativePath === '' ? [] : ['-C', $relativePath];

    if (is_dir(ROOT.'/'.$relativePath.'/.git') || is_file(ROOT.'/'.$relativePath.'/.git')) {
        $receipt['branch'] = branchOf($checkout);
        $receipt['commit'] = commitOf($checkout, $receipt['branch']);
    }
} catch (RuntimeException $refusal) {
    $receipt['diagnostic'] = $refusal->getMessage();
}

echo 'RECEIPT '.json_encode($receipt, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES).PHP_EOL;

/**
 * The full symbolic ref HEAD names, or null for a detached HEAD; any other failure is an unreadable repository.
 *
 * @param  list<string>  $checkout
 */
function branchOf(array $checkout): string|null
{
    [$exitCode, $output] = runGit([...$checkout, 'symbolic-ref', '-q', 'HEAD']);

    return match ($exitCode) {
        0 => trim($output),
        1 => null,
        default => throw new RuntimeException('git_unreadable'),
    };
}

/**
 * The commit HEAD points at, or null for an unborn branch whose ref is truly absent; a bad ref or object is refused.
 *
 * @param  list<string>  $checkout
 */
function commitOf(array $checkout, string|null $branch): string|null
{
    [$exitCode, $output] = runGit([...$checkout, 'rev-parse', '--verify', '-q', 'HEAD^{commit}']);

    if ($exitCode === 0) {
        return trim($output);
    }

    [$referenceExitCode] = runGit([...$checkout, 'show-ref', '--verify', '-q', (string) $branch]);

    if ($branch === null || $referenceExitCode === 0) {
        throw new RuntimeException('git_unreadable');
    }

    return null;
}
