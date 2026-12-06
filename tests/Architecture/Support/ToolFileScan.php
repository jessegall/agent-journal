<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * One tools/refactoring check of one file, read through ScanCache: the tool's own function reads the file's tree,
 * parsed the way the tools parse, and gives its faults as "line<TAB>fault", or the facts a judgement across files
 * needs.
 *
 * @implements FileScan<mixed>
 */
final readonly class ToolFileScan implements FileScan
{
    private const string TOOLS = 'tools/refactoring';

    /**
     * The tools' file that makes a file's tree as they read it, which the scan hands each judge.
     */
    private const string TREE_READER = 'php-parse.php';

    /**
     * A source file a tool loads from its own folder.
     */
    private const string INCLUDED_FILE = "#require(?:_once)? __DIR__\\.'/([\\w.-]+\\.php)'#";

    /**
     * @param  callable-string  $judge
     * @param  array<array-key, mixed>  $context
     */
    private function __construct(
        private string $judge,
        private string $version,
        private array $context,
        private bool $readsTree,
    ) {}

    /**
     * The scan of the tool's function, with the tool loaded so a test can also call its other functions.
     *
     * @param  string  $tool  the tool's file name in tools/refactoring, such as model-throws.php
     * @param  callable-string  $judge  the tool's function that takes a file, its code, its tree and the context and
     *                                  returns what it finds in the file
     * @param  array<array-key, mixed>  $context  what the judge needs from the other files, such as every model's
     *                                            scopes; a changed context judges every file again
     */
    public static function of(string $tool, string $judge, array $context = []): self
    {
        $toolFile = self::load($tool);

        return new self($judge, self::toolVersion($toolFile), $context, readsTree: true);
    }

    /**
     * The scan of a tool's function that reads only each file's text, so no file is parsed for it.
     *
     * @param  callable-string  $judge  the tool's function that takes a file, its code, an empty tree and the context
     * @param  array<array-key, mixed>  $context
     */
    public static function text(string $tool, string $judge, array $context = []): self
    {
        $toolFile = self::load($tool);

        return new self($judge, self::toolVersion($toolFile), $context, readsTree: false);
    }

    /**
     * Loads the tool's functions, so a test can call those that gather its context or judge across files, and gives
     * the tool's file.
     */
    public static function load(string $tool): string
    {
        $toolFile = dirname(__DIR__, 3).'/'.self::TOOLS."/{$tool}";
        require_once dirname(__DIR__, 3).'/'.self::TOOLS.'/'.self::TREE_READER;
        require_once $toolFile;

        return $toolFile;
    }

    public function key(): string
    {
        $contextHash = substr(sha1(serialize($this->context)), 0, 12);

        return "{$this->judge}-{$this->version}-{$contextHash}";
    }

    public function resultsIn(ParsedFile $file): array
    {
        $tree = $this->treeOf($file);

        return ($this->judge)($file->path, $file->code, $tree, $this->context);
    }

    /**
     * The file's tree as the tools read it; a text file, such as a script or a frontend file, has none, and a scan of
     * text reads none.
     *
     * @return list<Node>
     */
    private function treeOf(ParsedFile $file): array
    {
        if (! $this->readsTree || ! str_ends_with($file->path, '.php')) {
            return [];
        }

        return toolTree($file->path, $file->code);
    }

    /**
     * The version of the tool's code and every source file it loads, so a changed tool never reads the findings of its old
     * self and a change to another tool leaves its findings alone.
     */
    private static function toolVersion(string $tool): string
    {
        $files = self::toolFiles($tool, []);
        $hashes = array_map(sha1_file(...), $files);

        return substr(sha1(implode('', $hashes)), 0, 12);
    }

    /**
     * The tool's file and every source file it loads, and every source file those load in turn.
     *
     * @param  list<string>  $found  the files already found, which are not read again
     * @return list<string>
     */
    private static function toolFiles(string $tool, array $found): array
    {
        $found[] = $tool;
        $code = (string) file_get_contents($tool);
        preg_match_all(self::INCLUDED_FILE, $code, $includes);

        foreach ($includes[1] as $included) {
            $includedFile = dirname($tool)."/{$included}";
            $found = in_array($includedFile, $found, true) ? $found : self::toolFiles($includedFile, $found);
        }

        return $found;
    }
}
