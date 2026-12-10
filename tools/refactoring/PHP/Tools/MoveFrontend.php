<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Moves Vue and TypeScript files, each with its test beside it, and rewrites every import that names them, in the
 * project's frontend: through an alias of vite.domains.ts where the new folder has one, else as a relative path. Given
 * as `old/path.vue:new/path.vue` pairs from the project's root.
 */
final class MoveFrontend extends RefactorTool implements TakesArguments
{
    private const array FRONTEND_FOLDERS = ['resources/js', 'domain'];

    private const array PATTERNS = ['*.vue', '*.ts'];

    /**
     * @param  array<string, string>  $moves  old path to new path, from the project's root
     */
    public function __construct(private readonly array $moves, private readonly string $root) {}

    public static function fromArguments(array $arguments): static
    {
        $root = dirname(__DIR__, 4);
        $moves = [];

        foreach ($arguments as $argument) {
            $line = trim(explode('#', $argument, 2)[0]);

            if (str_starts_with($line, '--root=')) {
                $root = rtrim(substr($line, 7), '/');
            } elseif ($line !== '' && ! str_starts_with($line, '--')) {
                [$old, $new] = explode(':', $line, 2);
                $moves[$old] = $new;
            }
        }

        return new self($moves, $root);
    }

    protected function steps(): array
    {
        return [$this->moveFiles(...)];
    }

    private function moveFiles(CodebaseTree $tree): void
    {
        $moves = $this->withTests($this->moves);
        $aliases = $this->aliasesOf($tree->textFile("{$this->root}/vite.domains.ts")->committedCode());

        foreach ($this->frontendFiles($tree) as $file) {
            $path = substr($file->path, strlen($this->root) + 1);
            $destination = $moves[$path] ?? $path;
            $source = $file->committedCode();
            $rewritten = $this->rewrittenImports($source, $path, $destination, $moves, $aliases);

            if (isset($moves[$path])) {
                $tree->textFile("{$this->root}/{$destination}")->rewriteText($rewritten);
                $file->delete();
            } else {
                $file->rewriteText($rewritten);
            }
        }
    }

    /**
     * Each file to move, its test beside it included when there is one.
     *
     * @param  array<string, string>  $moves
     * @return array<string, string>
     */
    private function withTests(array $moves): array
    {
        $all = $moves;

        foreach ($moves as $old => $new) {
            $oldTest = $this->testOf($old);

            if (is_file("{$this->root}/{$oldTest}")) {
                $all[$oldTest] = $this->testOf($new);
            }
        }

        return $all;
    }

    private function testOf(string $path): string
    {
        return (string) preg_replace('/\.(vue|ts)$/', '.test.ts', $path);
    }

    /**
     * The import aliases and the folders they name, longest first.
     *
     * @return array<string, string>
     */
    private function aliasesOf(string $source): array
    {
        preg_match_all("/'(@[\\w\\/-]*)':\\s*'([^']+)'/", $source, $matches, PREG_SET_ORDER);
        $aliases = [];

        foreach ($matches as $match) {
            $aliases[$match[1]] = rtrim($match[2], '/');
        }

        uksort($aliases, fn (string $first, string $second): int => strlen($second) <=> strlen($first));

        return $aliases;
    }

    /**
     * @return list<TreeFile>
     */
    private function frontendFiles(CodebaseTree $tree): array
    {
        $files = [];

        foreach (self::FRONTEND_FOLDERS as $folder) {
            array_push($files, ...$tree->textFilesUnder("{$this->root}/{$folder}", self::PATTERNS));
        }

        return array_values(array_filter($files, fn (TreeFile $file) => ! str_contains($file->path, 'node_modules/')));
    }

    /**
     * @param  array<string, string>  $moves
     * @param  array<string, string>  $aliases
     */
    private function rewrittenImports(string $source, string $file, string $destination, array $moves, array $aliases): string
    {
        return (string) preg_replace_callback(
            '/(from\s+|import\s*\(\s*|import\s+)(["\'])([^"\']+)\2/',
            fn (array $match): string => $match[1].$match[2]
                .$this->specifierAfter($match[3], $file, $destination, $moves, $aliases).$match[2],
            $source,
        );
    }

    /**
     * The specifier an import needs once the moves are made: unchanged unless it names a moved file, or is relative
     * from a file that moves.
     *
     * @param  array<string, string>  $moves
     * @param  array<string, string>  $aliases
     */
    private function specifierAfter(string $specifier, string $file, string $destination, array $moves, array $aliases): string
    {
        $target = $this->targetOf($specifier, $file, $aliases);

        if ($target === null) {
            return $specifier;
        }

        $isMovedTarget = isset($moves[$target]);
        $isRelativeFromMovedFile = $destination !== $file && str_starts_with($specifier, '.');

        if (! $isMovedTarget && ! $isRelativeFromMovedFile) {
            return $specifier;
        }

        return $this->specifierFor($moves[$target] ?? $target, $destination, $aliases);
    }

    /**
     * The project path an import names, or none for a package.
     *
     * @param  array<string, string>  $aliases
     */
    private function targetOf(string $specifier, string $file, array $aliases): string|null
    {
        if (str_starts_with($specifier, '.')) {
            return $this->normalized(dirname($file).'/'.$specifier);
        }

        foreach ($aliases as $alias => $folder) {
            if ($specifier === $alias || str_starts_with($specifier, $alias.'/')) {
                return $folder.substr($specifier, strlen($alias));
            }
        }

        return null;
    }

    /**
     * How a file at the destination imports the target: relatively when the target sits in its folder or below, else
     * through an alias that holds the target.
     *
     * @param  array<string, string>  $aliases
     */
    private function specifierFor(string $target, string $destination, array $aliases): string
    {
        $relative = $this->relativePath(dirname($destination), $target);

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

    private function relativePath(string $from, string $to): string
    {
        $fromFolders = explode('/', $from);
        $toFolders = explode('/', $to);

        while ($fromFolders !== [] && $toFolders !== [] && $fromFolders[0] === $toFolders[0]) {
            array_shift($fromFolders);
            array_shift($toFolders);
        }

        $path = str_repeat('../', count($fromFolders)).implode('/', $toFolders);

        return str_starts_with($path, '../') ? $path : './'.$path;
    }

    private function normalized(string $path): string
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
}
