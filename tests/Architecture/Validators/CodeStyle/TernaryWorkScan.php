<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Ternary;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\TranslationCall;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\CodeStyle\TernaryNamer;

/**
 * The ternaries of a file that do work in a branch: a branch holds a call with arguments, such as a query chain, while
 * the other is a plain value such as null or does work of its own. A ternary between plain values or simple reads
 * passes.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class TernaryWorkScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'ternary-work-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Ternary::class) as $ternary) {
            if ($ternary->if === null) {
                continue;
            }

            $doesIfWork = self::holdsCallWithArguments($ternary->if);
            $doesElseWork = self::holdsCallWithArguments($ternary->else);

            if ($doesIfWork || $doesElseWork) {
                $results[] = [
                    'line' => $ternary->getStartLine(),
                    'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                ];
            }
        }

        return $results;
    }

    /**
     * Whether the value holds a call with arguments anywhere inside it; a closure's body is its own work.
     */
    private static function holdsCallWithArguments(Expr $value): bool
    {
        if ($value instanceof Expr\Closure || $value instanceof Expr\ArrowFunction || TranslationCall::is($value)) {
            return false;
        }

        if ($value instanceof CallLike && ! $value->isPartialFunctionApplication() && $value->getArgs() !== []) {
            return true;
        }

        foreach ($value->getSubNodeNames() as $name) {
            foreach (is_array($value->{$name}) ? $value->{$name} : [$value->{$name}] as $child) {
                $inner = $child instanceof Node\Arg || $child instanceof Node\ArrayItem ? $child->value : $child;

                if ($inner instanceof Expr && self::holdsCallWithArguments($inner)) {
                    return true;
                }
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * No ternary does work in a branch: a private method named for the value returns one branch early from an if and
     * then returns the other.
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
                    new FixtureCase('no ternary does work in a branch', ['tests/Fixtures/TernaryWork'], [
                        [
                            'line' => 16,
                            'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                        ],
                        [
                            'line' => 21,
                            'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                        ],
                        [
                            'line' => 35,
                            'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                        ],
                    ]),
                    new FixtureCase('a ternary with a call in one branch is listed and plain ones and a named method are not', ['tests/Fixtures/TernaryWork'], [
                        [
                            'line' => 16,
                            'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                        ],
                        [
                            'line' => 21,
                            'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                        ],
                        [
                            'line' => 35,
                            'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                        ],
                    ]),
                    new FixtureCase('the tool leaves the ternary whose value type the tree cannot tell', ['tests/Fixtures/TernaryWork'], [
                        [
                            'line' => 16,
                            'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                        ],
                        [
                            'line' => 21,
                            'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                        ],
                        [
                            'line' => 35,
                            'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                        ],
                    ]),
                ];
            }

            /**
             * The fix.
             */
            private const string FIX = 'Name each ternary as a private method; php tools/refactor name-ternaries --list=<file of "<file>:<line> [<name>]" lines> --apply moves most:';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/TernaryWork';

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_ternary_does_work_in_a_branch(): void
            {
                $faults = $this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($faults, self::FIX."\n".implode("\n", $faults));
            }

            public function test_a_ternary_with_a_call_in_one_branch_is_listed_and_plain_ones_and_a_named_method_are_not(): void
            {
                preg_match_all('#TernaryWork/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

                $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);

                $this->assertSame(
                    [
                        'InboxService:16',
                        'InboxService:21',
                        'InboxService:35',
                    ],
                    $actual,
                );
            }

            public function test_the_tool_leaves_the_ternary_whose_value_type_the_tree_cannot_tell(): void
            {
                $file = self::FIXTURE.'/InboxService.php';

                $tool = TernaryNamer::fromArguments([
                    "{$file}:16 shownLabel",
                    "{$file}:21 shownTarget",
                    "{$file}:35 inboxMessage",
                ]);

                $found = self::findingsAfterTool($tool, TernaryWorkScan::class, [self::FIXTURE]);

                $this->assertSame([
                    [
                        'line' => 16,
                        'fault' => 'a ternary doing work in a branch: name it as a private method that returns early',
                    ],
                ], $found);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(TernaryWorkScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
