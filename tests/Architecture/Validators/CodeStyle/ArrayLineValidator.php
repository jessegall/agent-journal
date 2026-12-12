<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ArrayLayoutPlan;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\ArrayLineWriter;

/**
 * Arrays are laid out as ArrayLayoutPlan says: a returned or yielded array one entry a line at every level, a cramped
 * array split, and an argument that fits its line joined.
 *
 * @extends CodeValidator<string>
 */
final readonly class ArrayLineValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'array-lines:1';
    }

    /**
     * The code and its tools.
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            ...self::domainCode(),
            base_path('tools'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ArrayLayoutPlan::editsFor($file->code, $file->statements) as $edit) {
            $faults[] = "{$edit['line']}\tan array not laid out";
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Lay the array out one entry a line, or join an argument that fits. Fix them all with php tools/refactor '
            .'array-lines --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ArrayLineWriter();
    }

    // ----------[ Tests ]----------

    /**
     * A returned array with nested ones on one line, a cramped array and a split argument that fits are found; a laid
     * out returned array passes.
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
                        'a returned array on one line, a cramped array and a split argument that fits are found',
                        ['tests/Fixtures/ArrayLines/Lists.php'],
                        [
                            "17\tan array not laid out",
                            "25\tan array not laid out",
                            "36\tan array not laid out",
                        ],
                    ),
                ];
            }
        };
    }
}
