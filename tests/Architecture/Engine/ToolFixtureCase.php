<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * One fixture a refactor tool proves itself on: the tool, built as the case needs it, runs over the input files
 * without writing, and each file must then read as its recorded copy under the after folder beside it.
 */
final readonly class ToolFixtureCase
{
    /**
     * The folder beside a fixture's inputs that holds each input as it must read after the tool.
     */
    public const string AFTER_FOLDER = 'after';

    /**
     * @param  string  $name
     * @param  RefactorTool  $tool
     * @param  list<string>  $paths  the input files, relative to the project, under tests/Fixtures
     * @param  list<string>  $createdPaths  new files the tool must write
     */
    public function __construct(
        public string $name,
        public RefactorTool $tool,
        public array $paths,
        public array $createdPaths = [],
    ) {}

    /**
     * Where the input must read as it does after the tool: the same name under the after folder beside it.
     */
    public static function afterPathOf(string $path): string
    {
        return dirname($path).'/'.self::AFTER_FOLDER.'/'.basename($path);
    }
}
