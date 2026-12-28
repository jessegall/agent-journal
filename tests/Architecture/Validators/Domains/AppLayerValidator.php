<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Use_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The parts of the app stand in layers, and each uses only those below it: the engine, then the drivers, then the tools of
 * agents, then the web. Each fault is "line<TAB>uses name".
 *
 * @extends CodeValidator<string>
 */
final readonly class AppLayerValidator extends CodeValidator
{
    /**
     * The layers above each one.
     */
    private const array ABOVE = [
        'Engine' => ['Drivers', 'Mcp', 'Http'],
        'Drivers' => ['Mcp', 'Http'],
        'Mcp' => ['Http'],
    ];

    /**
     * The uses that are left, by the class that has them: a list that only gets shorter.
     */
    private const array LEFT = [
        'App\\Mcp\\IndexTool' => ['App\\Http\\Filters\\Contracts\\ListFilter'],
        'App\\Mcp\\Tools\\IndexProcessesTool' => ['App\\Http\\Filters\\ProcessListFilter'],
        'App\\Mcp\\Tools\\IndexSystemLogTool' => ['App\\Http\\Filters\\SystemLogFilter'],
    ];

    /**
     * The layer a class of the app is in, also inside a fixture's namespace.
     */
    private const string LAYER = '/(?:^|\\\\)App\\\\([A-Z][A-Za-z]*)(?:\\\\|$)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'app-layers:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('app')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $class = NodeIndex::findInstanceOf($file->statements, ClassLike::class)[0] ?? null;
        $name = $class?->namespacedName?->toString() ?? '';
        $above = self::ABOVE[self::layerOf($name)] ?? [];
        $left = self::LEFT[$name] ?? [];
        $faults = [];
        $found = [];

        foreach (self::importsOf($file) as $import => $line) {
            if (! in_array(self::layerOf($import), $above, true)) {
                continue;
            }

            $found[] = $import;

            if (! in_array($import, $left, true)) {
                $faults[] = "{$line}\tuses {$import}";
            }
        }

        foreach (array_diff($left, $found) as $gone) {
            $faults[] = "{$class->getStartLine()}\tno longer uses {$gone}: take it out of the list";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A part of the app uses only the layers below it: the engine, the drivers, the tools of agents, the web. '
            .'Move a small type down, or let the lower layer define a contract that the higher one fills in.';
    }

    /**
     * The names the file imports, each with its line.
     *
     * @param  ParsedFile  $file
     * @return array<string, int>
     */
    private static function importsOf(ParsedFile $file): array
    {
        $imports = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Use_::class) as $import) {
            foreach ($import->uses as $use) {
                $imports[$use->name->toString()] = $import->getStartLine();
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, GroupUse::class) as $import) {
            foreach ($import->uses as $use) {
                $imports["{$import->prefix->toString()}\\{$use->name->toString()}"] = $import->getStartLine();
            }
        }

        return $imports;
    }

    /**
     * The layer the class is in; empty for one outside the app.
     */
    private static function layerOf(string $class): string
    {
        return preg_match(self::LAYER, $class, $found) === 1 ? $found[1] : '';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $folder = 'tests/Fixtures/AppLayers';

                return [
                    new FixtureCase('the engine uses no driver, no tool and no page', [
                        $folder,
                        "{$folder}/Engine/Shelf.php",
                    ], [
                        "7\tuses App\\Drivers\\Claude\\StreamJsonDriver",
                        "9\tuses App\\Http\\Pages\\PageObject",
                        "10\tuses App\\Mcp\\JournalTool",
                    ]),
                    new FixtureCase('a tool uses a driver and the engine', [
                        $folder,
                        "{$folder}/Mcp/ReadsShelf.php",
                    ], []),
                ];
            }
        };
    }
}
