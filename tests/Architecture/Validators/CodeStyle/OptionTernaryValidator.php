<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Expr\Ternary;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\OptionTernaryReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\OptionTernaryWriter;

/**
 * Finds a ternary that picks a Some of a value or a None, which is one maker: Option::fromValue() when its condition
 * tests the value itself for null, Option::when() when it tests something else.
 *
 * @extends CodeValidator<string>
 */
final readonly class OptionTernaryValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'option-ternaries:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Ternary::class) as $ternary) {
            if (OptionTernaryReader::isOptionTernary($ternary)) {
                $faults[] = "{$ternary->getStartLine()}\ta ternary between a Some and a None";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Write Option::fromValue($value) for a value that may be null, or Option::when($condition, $value) for a '
            .'value under another condition: php tools/refactor option-ternaries --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new OptionTernaryWriter();
    }

    // ----------[ Tests ]----------

    /**
     * Each such ternary is found in either order; one between two filled Options, between a None and another call, or
     * one whose condition checks the type of the value, is not.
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
                        'a ternary between a Some and a None is found in either order, any other ternary passes',
                        [
                            'tests/Fixtures/OptionTernaries/Desk.php',
                        ],
                        [
                            "23\ta ternary between a Some and a None",
                            "33\ta ternary between a Some and a None",
                        ],
                    ),
                ];
            }
        };
    }
}
