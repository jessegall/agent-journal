<?php

declare(strict_types=1);

/**
 * Moves Vue and TypeScript files, each with its test beside it, and rewrites every import that names them, in the
 * project's frontend: through an alias of vite.domains.ts where the new folder has one, else as a relative path.
 *
 *   php tools/refactoring/move-frontend.php resources/js/components/form/FieldPair.vue:resources/js/pages/account/partials/FieldPair.vue
 *   php tools/refactoring/move-frontend.php ... --apply [--root=<tree>]
 */
const FRONTEND_FOLDERS = ['resources/js', 'domain'];

main(array_slice($argv, 1));

/**
 * @param  list<string>  $arguments
 */
function main(array $arguments): void
{
    $root = rootOf($arguments);
    $moves = movesOf($arguments, $root);
    $aliases = aliasesOf($root);
    $edits = importEdits($root, $moves, $aliases);

    foreach ($moves as $old => $new) {
        echo "move {$old} {$new}\n";
    }

    foreach ($edits as $file => $source) {
        echo "rewrite {$file}\n";
    }

    if (in_array('--apply', $arguments, true)) {
        applyMoves($root, $moves, $edits);
    }
}

/**
 * @param  list<string>  $arguments
 */
function rootOf(array $arguments): string
{
    foreach ($arguments as $argument) {
        if (str_starts_with($argument, '--root=')) {
            return rtrim(substr($argument, 7), '/');
        }
    }

    return dirname(__DIR__, 2);
}

/**
 * Each file to move with its new folder, its test beside it included.
 *
 * @param  list<string>  $arguments
 * @return array<string, string>
 */
function movesOf(array $arguments, string $root): array
{
    $moves = [];

    foreach ($arguments as $argument) {
        if (str_starts_with($argument, '--')) {
            continue;
        }

        [$old, $new] = explode(':', $argument, 2);
        $moves[$old] = $new;
        $oldTest = testOf($old);

        if (is_file("{$root}/{$oldTest}")) {
            $moves[$oldTest] = testOf($new);
        }
    }

    return $moves;
}

function testOf(string $path): string
{
    return preg_replace('/\.(vue|ts)$/', '.test.ts', $path);
}

/**
 * The import aliases and the folders they name, longest first.
 *
 * @return array<string, string>
 */
function aliasesOf(string $root): array
{
    $source = (string) file_get_contents("{$root}/vite.domains.ts");
    preg_match_all("/'(@[\\w\\/-]*)':\\s*'([^']+)'/", $source, $matches, PREG_SET_ORDER);
    $aliases = [];

    foreach ($matches as $match) {
        $aliases[$match[1]] = rtrim($match[2], '/');
    }

    uksort($aliases, fn (string $first, string $second): int => strlen($second) <=> strlen($first));

    return $aliases;
}

/**
 * The new source of each frontend file whose imports name a moved file, or that moves itself.
 *
 * @param  array<string, string>  $moves
 * @param  array<string, string>  $aliases
 * @return array<string, string>
 */
function importEdits(string $root, array $moves, array $aliases): array
{
    $edits = [];

    foreach (frontendFiles($root) as $file) {
        $source = (string) file_get_contents("{$root}/{$file}");
        $destination = $moves[$file] ?? $file;
        $rewritten = preg_replace_callback(
            '/(from\s+|import\s*\(\s*|import\s+)(["\'])([^"\']+)\2/',
            fn (array $match): string => $match[1].$match[2].specifierAfter($match[3], $file, $destination, $moves, $aliases).$match[2],
            $source,
        );

        if ($rewritten !== $source) {
            $edits[$file] = $rewritten;
        }
    }

    return $edits;
}

/**
 * The specifier an import needs once the moves are made: unchanged unless it names a moved file, or is relative from a
 * file that moves.
 *
 * @param  array<string, string>  $moves
 * @param  array<string, string>  $aliases
 */
function specifierAfter(string $specifier, string $file, string $destination, array $moves, array $aliases): string
{
    $target = targetOf($specifier, $file, $aliases);

    if ($target === null) {
        return $specifier;
    }

    $isMovedTarget = isset($moves[$target]);
    $isRelativeFromMovedFile = $destination !== $file && str_starts_with($specifier, '.');

    if (! $isMovedTarget && ! $isRelativeFromMovedFile) {
        return $specifier;
    }

    return specifierFor($moves[$target] ?? $target, $destination, $aliases);
}

/**
 * The project path an import names, or none for a package.
 *
 * @param  array<string, string>  $aliases
 */
function targetOf(string $specifier, string $file, array $aliases): string|null
{
    if (str_starts_with($specifier, '.')) {
        return normalized(dirname($file).'/'.$specifier);
    }

    foreach ($aliases as $alias => $folder) {
        if ($specifier === $alias || str_starts_with($specifier, $alias.'/')) {
            return $folder.substr($specifier, strlen($alias));
        }
    }

    return null;
}

/**
 * How a file at the destination imports the target: relatively when the target sits in its folder or below, else through an
 * alias that holds the target.
 *
 * @param  array<string, string>  $aliases
 */
function specifierFor(string $target, string $destination, array $aliases): string
{
    $relative = relativePath(dirname($destination), $target);

    if (! str_starts_with($relative, '../')) {
        return $relative;
    }

    foreach ($aliases as $alias => $folder) {
        if (str_starts_with($target, $folder.'/')) {
            return $alias.substr($target, strlen($folder));
        }
    }

    return $relative;
}

function relativePath(string $from, string $to): string
{
    $fromFolders = explode('/', $from);
    $toFolders = explode('/', $to);

    while ($fromFolders !== [] && $toFolders !== [] && $fromFolders[0] === $toFolders[0]) {
        array_shift($fromFolders);
        array_shift($toFolders);
    }

    $up = str_repeat('../', count($fromFolders));
    $path = $up.implode('/', $toFolders);

    return str_starts_with($path, '../') ? $path : './'.$path;
}

function normalized(string $path): string
{
    $segments = [];

    foreach (explode('/', $path) as $segment) {
        match ($segment) {
            '', '.' => null,
            '..' => array_pop($segments),
            default => $segments[] = $segment,
        };
    }

    return implode('/', $segments);
}

/**
 * @return list<string>
 */
function frontendFiles(string $root): array
{
    $files = [];

    foreach (FRONTEND_FOLDERS as $folder) {
        if (! is_dir("{$root}/{$folder}")) {
            continue;
        }

        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$folder}", FilesystemIterator::SKIP_DOTS));

        foreach ($entries as $entry) {
            $path = substr($entry->getPathname(), strlen($root) + 1);

            if (preg_match('/\.(vue|ts)$/', $path) === 1 && ! str_contains($path, 'node_modules/')) {
                $files[] = $path;
            }
        }
    }

    sort($files);

    return $files;
}

/**
 * @param  array<string, string>  $moves
 * @param  array<string, string>  $edits
 */
function applyMoves(string $root, array $moves, array $edits): void
{
    foreach ($edits as $file => $source) {
        file_put_contents("{$root}/{$file}", $source);
    }

    foreach ($moves as $old => $new) {
        $folder = dirname("{$root}/{$new}");

        if (! is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        rename("{$root}/{$old}", "{$root}/{$new}");
    }
}
