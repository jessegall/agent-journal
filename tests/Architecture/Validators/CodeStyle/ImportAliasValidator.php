<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ImportAliasReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\NamespaceImporter;

/**
 * A class is imported under its own name: two classes of one name are told apart by importing their namespaces
 * (use App\Drivers\Claude; Claude\TerminalDriver), never by an alias. Each fault is "line<TAB>alias as class".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ImportAliasValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'import-alias:1';
    }

    public function paths(): array
    {
        return [...parent::paths(), base_path('tests'), base_path('engine-tests'), base_path('tools'), ...self::domainFolders('tests')];
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/ImportAliasReader.php')];
    }

    public function collect(ParsedFile $file): array
    {
        $aliased = ImportAliasReader::aliasedIn($file->statements);

        return array_map(self::faultOf(...), $aliased);
    }

    public function message(): string
    {
        return 'Import the namespace and name the class through it (use App\Drivers\Claude; Claude\TerminalDriver) '
            .'instead of an alias. Rewrite them with php tools/refactor namespace-imports --apply';
    }

    public function fixingTool(): RefactorTool
    {
        return new NamespaceImporter();
    }

    /**
     * The fault of one aliased import.
     */
    private static function faultOf(UseItem $item): string
    {
        return "{$item->getStartLine()}\t{$item->alias} as {$item->name}";
    }

    // ----------[ Tests ]----------

    /**
     * An aliased import is found; one under the class's own name is not.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'an aliased import is found, a plain one is not',
                        ['tests/Fixtures/ImportAliases/Aliased.php'],
                        [
                            "8\tBaseDispatcher as Illuminate\\Contracts\\Bus\\Dispatcher",
                            "9\tEventDispatcher as Illuminate\\Contracts\\Events\\Dispatcher",
                            "10\tGreetingContract as Tests\\Fixtures\\ImportAliases\\Contracts\\Greeting",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
