<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ChoiceChainReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A method that picks one of three or more fixed values through a chain of ifs or ternaries, each asking its own
 * yes-or-no, holds a state: an enum named for it, worked out once, and a match on it. The PHP twin of
 * ConditionChainValidator. Each fault is "line<TAB>Class::method picks one of N values".
 *
 * @extends CodeValidator<string>
 */
final readonly class ChoiceChainValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'choice-chains:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            foreach ($class->getMethods() as $method) {
                foreach (ChoiceChainReader::chainsIn($method) as $chain) {
                    $faults[] = "{$chain->start->getStartLine()}\t{$class->name}::{$method->name} picks one of {$chain->values} values";
                }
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
        return 'Yes-or-no answers that each pick their own value hold a state: write an enum named for it with a case per '
            .'value, work out its case once, and give each value with a match on the case.';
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
                        'ifs, an if with elseifs and nested ternaries that pick three fixed values by their own answers are found',
                        [
                            'tests/Fixtures/ChoiceChains/Lamp.php',
                        ],
                        [
                            "23\tLamp::restingLabelOf picks one of 3 values",
                            "39\tLamp::label picks one of 3 values",
                            "53\tLamp::status picks one of 3 values",
                        ],
                    ),
                    new FixtureCase(
                        'guards, comparisons with constants, one subject asked several ways, two values, numbers, repeated or worked-out values are left',
                        [
                            'tests/Fixtures/ChoiceChains/Switchboard.php',
                            'tests/Fixtures/ChoiceChains/LampStatus.php',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
