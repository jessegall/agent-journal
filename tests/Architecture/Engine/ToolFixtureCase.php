<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * One fixture a refactor tool proves itself on: the tool, built as the case needs it, runs over the input files
 * without writing, and each file must then read as its recorded copy under the after folder beside it. A case on an
 * extension runs for real on a copy of its before folder, which must then hold what its after folder holds.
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
     * @param  Option<string>  $packageFolder  the folder under tests/Fixtures that holds the extension before and after
     */
    public function __construct(
        public string $name,
        public RefactorTool $tool,
        public array $paths,
        public array $createdPaths = [],
        public Option $packageFolder = new None(),
    ) {}

    /**
     * A case on an extension, whose folder holds it under before and as the tool leaves it under after.
     */
    public static function onPackage(string $name, RefactorTool $tool, string $folder): self
    {
        return new self($name, $tool, [], packageFolder: new Some($folder));
    }

    /**
     * Where the input must read as it does after the tool: the same name under the after folder beside it.
     */
    public static function afterPathOf(string $path): string
    {
        return dirname($path).'/'.self::AFTER_FOLDER.'/'.basename($path);
    }
}
