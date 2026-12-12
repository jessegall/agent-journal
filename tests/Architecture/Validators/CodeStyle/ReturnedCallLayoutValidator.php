<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ReturnedCallLayout;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\ReturnedCallWriter;

/**
 * A returned or yielded call stands on one line when it fits there with at most five arguments, else with its arguments
 * one per line. Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class ReturnedCallLayoutValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'returned-call-layout:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/ReturnedCallLayout.php')];
    }

    #[Override]
    public function paths(): array
    {
        return [...parent::paths(), base_path('tests'), base_path('tools'), ...self::domainFolders('tests')];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $changes = ReturnedCallLayout::changesIn($file->code, $file->statements);

        return array_map(
            static fn (array $change): string => "{$change['line']}\ta returned or yielded call stands the wrong way",
            $changes,
        );
    }

    #[Override]
    public function message(): string
    {
        return 'Put a returned or yielded call on one line when it fits in 120 characters with at most five arguments, '
            .'else its arguments one per line: php tools/refactor returned-calls --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ReturnedCallWriter();
    }

    // ----------[ Tests ]----------

    /**
     * Calls wrapped without a reason and calls of many arguments on one line are found; a call that is too wide, a chain
     * and a call with an array are not.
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
                        'each call that stands the wrong way is found, and no other',
                        ['tests/Fixtures/RefactorTools/ReturnedCalls/Wrapped.php', 'tests/Fixtures/RefactorTools/ReturnedCalls/Kept.php'],
                        [
                            "18\ta returned or yielded call stands the wrong way",
                            "27\ta returned or yielded call stands the wrong way",
                            "32\ta returned or yielded call stands the wrong way",
                            "36\ta returned or yielded call stands the wrong way",
                            "45\ta returned or yielded call stands the wrong way",
                            "52\ta returned or yielded call stands the wrong way",
                        ],
                    ),
                ];
            }
        };
    }
}
