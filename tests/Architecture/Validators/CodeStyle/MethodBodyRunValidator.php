<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\MethodBodyRunFinder;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\MethodBodyCaller;

/**
 * Statements that repeat, whole and in order, the body of another method of the class, which they could call instead.
 * Each fault is "line<TAB>Class::host repeats Class::method".
 *
 * @extends CodeValidator<string>
 */
final readonly class MethodBodyRunValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'method-body-runs:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach (MethodBodyRunFinder::runsOf($class) as $run) {
                $faults[] = "{$run->statements[0]->getStartLine()}\t{$class->name}::{$run->host} repeats {$class->name}::{$run->method}";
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
        return 'Statements that a method of the class already does together are a call of that method: '
            .'php tools/refactor method-body-calls --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new MethodBodyCaller();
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
                        'statements that repeat a method with its values are found; a run with another statement and a lone call are not',
                        [
                            'tests/Fixtures/MethodBodyRuns',
                        ],
                        [
                            "25\tShelf::widen repeats Shelf::saveChange",
                            "34\tShelf::rename repeats Shelf::saveChange",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
