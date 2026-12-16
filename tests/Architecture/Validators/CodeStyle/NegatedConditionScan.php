<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BooleanNot;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\NegatedConditionWriter;

/**
 * The negations of a file that say less plainly what a condition without them says: a ! in front of a comparison,
 * which has an opposite operator, or in front of an && or ||, whose negation goes inside.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class NegatedConditionScan extends CodeValidator
{
    /**
     * The comparisons that have an opposite operator, such as < for >=.
     */
    private const array COMPARISONS = [
        BinaryOp\Identical::class,
        BinaryOp\NotIdentical::class,
        BinaryOp\Equal::class,
        BinaryOp\NotEqual::class,
        BinaryOp\Smaller::class,
        BinaryOp\SmallerOrEqual::class,
        BinaryOp\Greater::class,
        BinaryOp\GreaterOrEqual::class,
    ];

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'negated-condition-1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, BooleanNot::class) as $negation) {
            $fault = match (true) {
                in_array($negation->expr::class, self::COMPARISONS, true) => 'a negated comparison: write the opposite operator',
                $negation->expr instanceof BinaryOp\BooleanAnd, $negation->expr instanceof BinaryOp\BooleanOr => 'a negated && or ||: negate each side and swap the operator',
                default => null,
            };

            if ($fault !== null) {
                $results[] = [
                    'line' => $negation->getStartLine(),
                    'fault' => $fault,
                ];
            }
        }

        return $results;
    }

    #[Override]
    public function message(): string
    {
        return 'Write each negated comparison, && and || out with each side turned around. Write them all with '
            .'php tools/refactor negated-conditions --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new NegatedConditionWriter();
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
                    new FixtureCase('no comparison or and or is negated', ['tests/Fixtures/NegatedConditions'], [
                        [
                            'line' => 14,
                            'fault' => 'a negated comparison: write the opposite operator',
                        ],
                        [
                            'line' => 19,
                            'fault' => 'a negated && or ||: negate each side and swap the operator',
                        ],
                    ], leftAfterTool: []),
                    new FixtureCase('a negated comparison and a negated and are listed and plain conditions are not', ['tests/Fixtures/NegatedConditions'], [
                        [
                            'line' => 14,
                            'fault' => 'a negated comparison: write the opposite operator',
                        ],
                        [
                            'line' => 19,
                            'fault' => 'a negated && or ||: negate each side and swap the operator',
                        ],
                    ]),
                ];
            }

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/NegatedConditions';

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_comparison_or_and_or_is_negated(): void
            {
                $this->assertNoResults($this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]));
            }

            public function test_a_negated_comparison_and_a_negated_and_are_listed_and_plain_conditions_are_not(): void
            {
                preg_match_all('#NegatedConditions/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

                $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);

                $this->assertSame(
                    [
                        'BookcaseValidator:14',
                        'BookcaseValidator:19',
                    ],
                    $actual,
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(NegatedConditionScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
