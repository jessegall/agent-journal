<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ForwardingClosureReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\PartialCallWriter;

/**
 * An arrow function that only passes its parameters on to one call, which the call with ? in place of each parameter
 * says, or the call with ... when it takes only them. Each fault is "line".
 *
 * @extends CodeValidator<string>
 */
final readonly class ForwardingClosureValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'forwarding-closures:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (ForwardingClosureReader::closuresIn($file->statements) as [$closure]) {
            $faults[] = (string) $closure->getStartLine();
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A closure that only passes its parameters on to one call is that call with ? for each parameter, '
            .'$this->scaled(?, $by), or with ... when it takes only them: php tools/refactor partial-calls --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new PartialCallWriter();
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a closure that only passes its parameters on is found; one that changes, repeats or calls on one is not',
                        [
                            'tests/Fixtures/ForwardingClosures',
                        ],
                        [
                            '21',
                            '30',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
