<?php

declare(strict_types=1);

/*
 * Makes or finds one agent's linked Git worktree in the exported repository mounted at its machine path, and prints one
 * receipt line: RECEIPT, then JSON with the operation and worktree echoed, its branch, base commit and a diagnostic.
 * Usage: worktree.php <folder> <operation> <worktree> <branch> <relative path>
 */

require __DIR__.'/folder.php';

const MOST_BRANCH_TRIES = 20;

[, $folderId, $operationId, $treeId, $branch, $relativePath] = $argv;

$receipt = [
    'operationId' => $operationId,
    'treeId' => $treeId,
    'branch' => null,
    'baseCommit' => null,
    'relativePath' => $relativePath,
    'diagnostic' => null,
];

try {
    identityOfRoot();
    checkMarker($folderId);
    assertSupportedRepository();
    [$receipt['branch'], $receipt['baseCommit']] = checkout(ROOT.'/'.$relativePath, $branch);
    excludeJournalFolder();
} catch (RuntimeException $refusal) {
    $receipt['diagnostic'] = $refusal->getMessage();
}

echo 'RECEIPT '.json_encode($receipt, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES).PHP_EOL;

/**
 * Runs Git on the repository with no configuration of the machine, no hooks and no file system monitor, and gives
 * back its output; a failing Git ends the operation with the diagnostic.
 *
 * @param  list<string>  $arguments
 */
function git(array $arguments, string $diagnostic): string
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
    fclose($pipes[1]);
    fclose($pipes[2]);

    if (proc_close($process) !== 0) {
        throw new RuntimeException($diagnostic);
    }

    return (string) $output;
}

/**
 * Only an ordinary checkout with its own .git folder, a first commit, no submodules and no moved working tree.
 */
function assertSupportedRepository(): void
{
    if (! is_dir(ROOT.'/.git') || is_link(ROOT.'/.git')) {
        throw new RuntimeException('not_a_plain_git_checkout');
    }

    git(['rev-parse', '--verify', 'HEAD^{commit}'], 'repository_has_no_commit');

    if (file_exists(ROOT.'/.gitmodules')) {
        throw new RuntimeException('submodules_not_supported');
    }

    if (trim(git(['config', '--get', '--default=', 'core.worktree'], 'repository_config_unreadable')) !== '') {
        throw new RuntimeException('moved_working_tree_not_supported');
    }
}

/**
 * The branch and base commit of the agent's checkout: the one Git already lists at the path, kept with its files as
 * they are, or a new branch from the committed head on the first free name; an unknown folder at the path is refused.
 *
 * @return array{string, string}
 */
function checkout(string $path, string $branch): array
{
    $listed = listedWorktrees();

    if (isset($listed[$path])) {
        return [$listed[$path], trim(git(['rev-parse', 'HEAD'], 'head_unreadable'))];
    }

    if (file_exists($path) || is_link($path)) {
        throw new RuntimeException('unknown_folder_at_worktree_path');
    }

    $base = trim(git(['rev-parse', '--verify', 'HEAD^{commit}'], 'repository_has_no_commit'));
    $free = freeBranch($branch);
    git(['worktree', 'add', '-b', $free, '--', $path, $base], 'worktree_not_added');

    if ((listedWorktrees()[$path] ?? null) !== $free) {
        throw new RuntimeException('worktree_not_registered');
    }

    return [$free, $base];
}

/**
 * The branch name, or the first with a numbered suffix that no ref holds yet.
 */
function freeBranch(string $branch): string
{
    for ($try = 1; $try <= MOST_BRANCH_TRIES; $try++) {
        $name = $try === 1 ? $branch : "{$branch}-{$try}";

        if (git(['for-each-ref', '--format=%(refname)', "refs/heads/{$name}"], 'refs_unreadable') === '') {
            return $name;
        }
    }

    throw new RuntimeException('no_free_branch_name');
}

/**
 * Each linked worktree Git lists, by its path, with the branch it has checked out.
 *
 * @return array<string, string>
 */
function listedWorktrees(): array
{
    $listed = [];
    $records = explode("\0\0", git(['worktree', 'list', '--porcelain', '-z'], 'worktrees_unreadable'));

    foreach ($records as $record) {
        $fields = [];

        foreach (explode("\0", $record) as $line) {
            [$key, $value] = array_pad(explode(' ', $line, 2), 2, '');
            $fields[$key] = $value;
        }

        if (isset($fields['worktree'], $fields['branch'])) {
            $listed[$fields['worktree']] = substr($fields['branch'], strlen('refs/heads/'));
        }
    }

    return $listed;
}

/**
 * Keeps the journal's folder out of Git's untracked files through the repository's own exclude list, never .gitignore.
 */
function excludeJournalFolder(): void
{
    $exclude = ROOT.'/.git/info/exclude';
    $rules = is_file($exclude) ? (string) file_get_contents($exclude) : '';

    if (in_array('/.journal/', explode("\n", $rules), true)) {
        return;
    }

    if (! is_dir(dirname($exclude)) && ! @mkdir(dirname($exclude), 0775, true)) {
        throw new RuntimeException('exclude_not_writable');
    }

    $separator = $rules === '' || str_ends_with($rules, "\n") ? '' : "\n";

    if (@file_put_contents($exclude, $rules.$separator."/.journal/\n") === false) {
        throw new RuntimeException('exclude_not_writable');
    }
}
