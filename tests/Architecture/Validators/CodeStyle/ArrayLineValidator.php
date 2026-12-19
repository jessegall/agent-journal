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
 * Arrays are laid out as ArrayLayoutPlan says: an array with keys and two or more entries one entry a line, a list of
 * values on one line when it fits.
 *
 * @extends CodeValidator<string>
 */
final readonly class ArrayLineValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'array-lines:3';
    }

    #[Override]
    public function paths(): array
    {
        return [base_path('app'), ...self::domainCode(), base_path('tools')];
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
        return 'Open an array with keys one entry a line, and keep a list of values on its line. Fix them all with php tools/refactor '
            .'array-lines --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ArrayLineWriter();
    }

    // ----------[ Tests ]----------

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
                        'an array with keys on one line and a list of values that fits but is split are found; one that is too long is not',
                        ['tests/Fixtures/ArrayLines/Lists.php'],
                        [
                            "17\tan array not laid out",
                            "25\tan array not laid out",
                            "39\tan array not laid out",
                            "42\tan array not laid out",
                            "52\tan array not laid out",
                            "72\tan array not laid out",
                        ],
                    ),
                ];
            }
        };
    }
}
