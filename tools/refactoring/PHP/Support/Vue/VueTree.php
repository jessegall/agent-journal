<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * The Vue files of a tree by their paths from the project's folder: those it was made of, or else the whole frontend.
 */
final readonly class VueTree
{
    /**
     * The folders.
     */
    private const array FOLDERS = [
        'resources/js',
        'domain',
    ];

    /**
     * The parts of a path of code a generator writes.
     */
    private const array GENERATED = [
        '/generated/',
        '/actions/',
        '/routes/',
    ];

    /**
     * @param  CodebaseTree  $tree
     * @param  string  $project  the folder the paths start from
     * @param  array<string, TreeFile>  $files
     */
    private function __construct(
        private CodebaseTree $tree,
        private string $project,
        private array $files,
    ) {}

    /**
     * @param  CodebaseTree  $tree
     * @return self
     */
    public static function of(CodebaseTree $tree): self
    {
        $project = '';
        $files = [];

        foreach (self::filesOf($tree) as $file) {
            $located = VueFile::located($file->path);
            $isGenerated = array_any(self::GENERATED, static fn (string $folder): bool => str_contains($file->path, $folder));

            if ($located !== [] && ! $isGenerated) {
                [$project, $path] = $located;

                $files[$path] = $file;
            }
        }

        ksort($files);

        return new self($tree, $project, $files);
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return array_keys($this->files);
    }

    /**
     * The name of each component.
     *
     * @return list<string>
     */
    public function names(): array
    {
        $written = array_filter($this->paths(), fn (string $path): bool => $this->codeOf($path) !== '');

        return array_values(array_map(static fn (string $path): string => basename($path, '.vue'), $written));
    }

    /**
     * The code of a file of the project; empty when it is not there.
     */
    public function codeOf(string $path): string
    {
        return $this->tree->textFile($this->project.$path)->committedCode();
    }

    /**
     * @param  string  $path
     * @param  string  $code
     * @return void
     */
    public function write(string $path, string $code): void
    {
        $this->tree->textFile($this->project.$path)->rewriteText($code);
    }

    /**
     * @param  CodebaseTree  $tree
     * @return list<TreeFile>
     */
    private static function filesOf(CodebaseTree $tree): array
    {
        $files = [];

        foreach ($tree->files('<template') as $file) {
            if (str_ends_with($file->path, '.vue')) {
                $files[] = $file;
            }
        }

        foreach ($files === [] ? self::FOLDERS : [] as $folder) {
            array_push($files, ...$tree->textFilesUnder("{$tree->root()}/{$folder}", ['*.vue']));
        }

        return $files;
    }
}
