<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
     * @param  array<string, TreeFile>  $files
     * @param  Option<string>  $project  the folder the paths start from; none for a tree without Vue files
     */
    private function __construct(
        private CodebaseTree $tree,
        private array $files,
        private Option $project = new None(),
    ) {}

    /**
     * @param  CodebaseTree  $tree
     * @return self
     */
    public static function of(CodebaseTree $tree): self
    {
        $project = new None();
        $files = [];

        foreach (self::filesOf($tree) as $file) {
            $located = VueFile::located($file->path);
            $isGenerated = array_any(self::GENERATED, str_contains($file->path, ?));

            if ($located !== [] && ! $isGenerated) {
                [$folder, $path] = $located;
                $project = new Some($folder);

                $files[$path] = $file;
            }
        }

        ksort($files);

        return new self($tree, $files, $project);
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
        $written = array_filter($this->paths(), $this->holdsCode(...));

        return array_values(array_map(basename(?, '.vue'), $written));
    }

    /**
     * The code of a file of the project; refused when it is not there.
     */
    public function codeOf(string $path): string
    {
        return $this->tree->textFile($this->pathOf($path))->committedCode();
    }

    /**
     * The code of a file of the project as the steps left it; none when it is not there.
     *
     * @param  string  $path
     * @return Option<string>
     */
    public function writtenCodeOf(string $path): Option
    {
        return $this->tree->textFile($this->pathOf($path))->writtenCode();
    }

    /**
     * Whether the file is there and holds code.
     */
    private function holdsCode(string $path): bool
    {
        return $this->writtenCodeOf($path)->flatMap(Option::fromText(...))->isDefined();
    }

    /**
     * @param  string  $path
     * @param  string  $code
     * @return void
     */
    public function write(string $path, string $code): void
    {
        $this->tree->textFile($this->pathOf($path))->rewriteText($code);
    }

    /**
     * The full path of a file, from its path from the project's folder.
     */
    private function pathOf(string $path): string
    {
        $pieces = [
            ...$this->project,
            $path,
        ];

        return implode($pieces);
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
