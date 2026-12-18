<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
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
        return array_map(self::faultOf(...), self::libraryImportsIn($file->statements));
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
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
