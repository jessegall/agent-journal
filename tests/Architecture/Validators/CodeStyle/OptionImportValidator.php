<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\OptionImportSwitcher;

/**
 * An import of the library's Option, Some or None, where the engine's own one stands in its place. Each fault is
 * "line<TAB>imported class".
 *
 * @extends CodeValidator<string>
 */
final readonly class OptionImportValidator extends CodeValidator
{
    /**
     * The engine's Option class in place of each of the library's, by the library's.
     */
    public const array ENGINE_CLASSES = [
        'PhpOption\Option' => 'App\Engine\Options\Option',
        'PhpOption\Some' => 'App\Engine\Options\Some',
        'PhpOption\None' => 'App\Engine\Options\None',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'option-imports:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = array_map(self::faultOf(...), self::libraryImportsIn($file->statements));

        foreach (self::documentedLibraryNamesIn($file->statements) as $node) {
            $faults[] = "{$node->getStartLine()}\tdoc comment names \\PhpOption";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Import the engine\'s App\Engine\Options\Option, Some and None, never the library\'s, so every Option the '
            .'journal makes and asks for is its own. Switch them with php tools/refactor option-imports --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OptionImportSwitcher();
    }

    /**
     * Each import of the library's Option, Some or None in the statements.
     *
     * @param  array<Node>  $statements
     * @return list<UseItem>
     */
    public static function libraryImportsIn(array $statements): array
    {
        $imports = [];

        foreach (NodeIndex::findInstanceOf($statements, Use_::class) as $use) {
            foreach ($use->uses as $item) {
                if ($use->type === Use_::TYPE_NORMAL && isset(self::ENGINE_CLASSES[$item->name->toString()])) {
                    $imports[] = $item;
                }
            }
        }

        return $imports;
    }

    /**
     * Each statement whose doc comment writes the library's Option, Some or None in full, such as an @column line.
     *
     * @param  array<Node>  $statements
     * @return list<Stmt>
     */
    public static function documentedLibraryNamesIn(array $statements): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($statements, Stmt::class) as $statement) {
            if (str_contains($statement->getDocComment()?->getText() ?? '', '\\PhpOption\\')) {
                $found[] = $statement;
            }
        }

        return $found;
    }

    /**
     * The doc comment with each library class written in full replaced by the engine's.
     */
    public static function switchedDocumentOf(string $text): string
    {
        $replacements = [];

        foreach (self::ENGINE_CLASSES as $library => $engine) {
            $replacements['\\'.$library] = '\\'.$engine;
        }

        return strtr($text, $replacements);
    }

    /**
     * The fault of one import.
     */
    private static function faultOf(UseItem $item): string
    {
        return "{$item->getStartLine()}\t{$item->name}";
    }

    // ----------[ Tests ]----------

    /**
     * The library's Option, Some and None imported are found; the engine's are not.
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
                return [
                    new FixtureCase(
                        'the library\'s Option, Some and None imported are found; the engine\'s are not',
                        [
                            'tests/Fixtures/OptionImports/Lamp.php',
                            'tests/Fixtures/OptionImports/Shade.php',
                        ],
                        [
                            "7\tPhpOption\\None",
                            "8\tPhpOption\\Option",
                            "9\tPhpOption\\Some",
                            "31\tdoc comment names \\PhpOption",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
