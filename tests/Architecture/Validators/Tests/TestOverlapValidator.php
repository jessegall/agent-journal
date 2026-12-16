<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Tests that doesOverlap, by the commands each test method runs, the classes it touches and its assertions: the pairs whose
 * sets are near-identical (Jaccard at or above the threshold) and the tests a command test's set holds whole. Per file
 * of tests it gives each test method of enough facts with them.
 *
 * @extends CodeValidator<array{string, list<string>}>
 */
final readonly class TestOverlapValidator extends CodeValidator
{
    /**
     * The fewest facts a test needs before it is compared.
     */
    private const int SMALLEST_SET = 4;

    /**
     * The Jaccard score at which two tests doesOverlap.
     */
    public const float OVERLAP_THRESHOLD = 0.8;

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'test-doesOverlap:7';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (! str_ends_with($file->path, 'Test.php')) {
            return [];
        }

        $tests = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            if (! str_starts_with($method->name->toString(), 'test_')) {
                continue;
            }

            $facts = self::factsOf($method);

            if (count($facts) >= self::SMALLEST_SET) {
                $tests[] = [
                    $method->name->toString(),
                    $facts,
                ];
            }
        }

        return $tests;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Merge or remove the tests that doesOverlap.';
    }

    /**
     * The overlapping and covered tests, each a line of kind, score and the two tests, from each test's facts.
     *
     * @param  array<string, list<string>>  $tests
     * @param  float  $threshold
     * @return list<string>
     */
    public static function overlapLines(array $tests, float $threshold): array
    {
        return [
            ...self::overlaps($tests, $threshold),
            ...self::coveredByCommandTests($tests),
        ];
    }

    /**
     * The commands a test runs, the classes it names and the assertions it makes, each kept apart by its kind.
     *
     * @param  ClassMethod  $method
     * @return list<string>
     */
    private static function factsOf(ClassMethod $method): array
    {
        $facts = [];

        foreach (NodeIndex::find($method->stmts ?? [], static fn (Node $node) => true) as $node) {
            if ($node instanceof New_ && $node->class instanceof Name) {
                $class = $node->class->getLast();

                $facts[] = str_ends_with($class, 'Command') ? "runs {$class}" : "makes {$class}";
            }

            if ($node instanceof ClassConstFetch && $node->class instanceof Name && $node->name instanceof Identifier) {
                $facts[] = "says {$node->class->getLast()}::{$node->name->toString()}";
            }

            if ($node instanceof StaticCall && $node->class instanceof Name) {
                $facts[] = "uses {$node->class->getLast()}";

                if ($node->name instanceof Identifier) {
                    $facts[] = "calls {$node->class->getLast()}::{$node->name->toString()}";
                }
            }

            if ($node instanceof PropertyFetch && $node->name instanceof Identifier) {
                $facts[] = "reads {$node->name->toString()}";
            }

            if ($node instanceof MethodCall && $node->name instanceof Identifier) {
                $name = $node->name->toString();

                $facts[] = str_starts_with($name, 'assert') ? "asserts {$name}" : "calls {$name}";
            }

            // The values a test is handed set its cases apart: two refusals of different inputs are no doesOverlap.
            if ($node instanceof String_ || $node instanceof Int_ || $node instanceof Float_) {
                $facts[] = "says {$node->value}";
            }
        }

        return $facts;
    }

    /**
     * The pairs of tests whose facts are near-identical, compared only where two tests run, make or use a class in common,
     * since a pair sharing only assertions is no doesOverlap.
     *
     * @param  array<string, list<string>>  $tests
     * @param  float  $threshold
     * @return list<string>
     */
    private static function overlaps(array $tests, float $threshold): array
    {
        $lines = [];

        foreach (self::candidatePairs($tests) as [$first, $second]) {
            if (! self::sharesItsSubjects($tests[$first], $tests[$second])) {
                continue;
            }

            $score = self::sequenceSimilarity($tests[$first], $tests[$second]);

            if ($score >= $threshold) {
                $lines[] = sprintf("doesOverlap\t%.2f\t%s\t%s", $score, $first, $second);
            }
        }

        return $lines;
    }

    /**
     * Each pair of tests that share a class fact, once.
     *
     * @param  array<string, list<string>>  $tests
     * @return list<array{string, string}>
     */
    private static function candidatePairs(array $tests): array
    {
        $byFact = [];

        foreach ($tests as $name => $facts) {
            foreach (array_unique($facts) as $fact) {
                if (self::namesAClass($fact)) {
                    $byFact[$fact][] = $name;
                }
            }
        }

        $pairs = [];

        foreach ($byFact as $names) {
            $count = count($names);

            for ($first = 0; $first < $count; $first++) {
                for ($second = $first + 1; $second < $count; $second++) {
                    $pairs["{$names[$first]}|{$names[$second]}"] = [
                        $names[$first],
                        $names[$second],
                    ];
                }
            }
        }

        return array_values($pairs);
    }

    /**
     * The tests outside the command test folders whose whole set of facts a command test's set holds.
     *
     * @param  array<string, list<string>>  $tests
     * @return list<string>
     */
    private static function coveredByCommandTests(array $tests): array
    {
        $commandTests = array_filter($tests, self::isCommandTest(...), ARRAY_FILTER_USE_KEY);
        $lines = [];

        foreach ($tests as $name => $facts) {
            if (self::isCommandTest($name)) {
                continue;
            }

            foreach ($commandTests as $commandTest => $commandFacts) {
                if (array_diff($facts, $commandFacts) === []) {
                    $lines[] = sprintf("covered\t%.2f\t%s\t%s", self::jaccard($facts, $commandFacts), $name, $commandTest);
                }
            }
        }

        return $lines;
    }

    /**
     * Whether the test sits in a command test folder: tests/Commands/<Subject> or domain/<Domain>/tests/Commands.
     */
    /**
     * Whether the fact is that the test runs, makes or uses a class, the facts a pair must share to be compared.
     */
    /**
     * Whether two tests make, run and use the same classes: tests of different subjects are never duplicates,
     * however alike their steps.
     *
     * @param  list<string>  $first
     * @param  list<string>  $second
     * @return bool
     */
    private static function sharesItsSubjects(array $first, array $second): bool
    {
        $firstClasses = array_unique(array_filter($first, self::namesAClass(...)));
        $secondClasses = array_unique(array_filter($second, self::namesAClass(...)));

        return array_diff($firstClasses, $secondClasses) === [] && array_diff($secondClasses, $firstClasses) === [];
    }

    /**
     * @param  string  $fact
     * @return bool
     */
    private static function namesAClass(string $fact): bool
    {
        return str_starts_with($fact, 'runs ') || str_starts_with($fact, 'makes ') || str_starts_with($fact, 'uses ');
    }

    /**
     * @param  string  $name
     * @return bool
     */
    private static function isCommandTest(string $name): bool
    {
        return preg_match('#(^|/)Commands/[^/]+Test\.php::#', $name) === 1;
    }

    /**
     * @param  list<string>  $first
     * @param  list<string>  $second
     */
    /**
     * How alike two tests' facts are in order: one minus the share of edits that turn one list into the other. Two
     * tests that do the same in the same order score near one; sibling cases with other values do not.
     *
     * @param  list<string>  $first
     * @param  list<string>  $second
     * @return float
     */
    private static function sequenceSimilarity(array $first, array $second): float
    {
        $longest = max(count($first), count($second));

        if ($longest === 0) {
            return 0.0;
        }

        $previous = range(0, count($second));

        foreach ($first as $item => $fact) {
            $current = [$item + 1];

            foreach ($second as $column => $other) {
                $cost = $fact === $other ? 0 : 1;

                $current[] = min($previous[$column + 1] + 1, $current[$column] + 1, $previous[$column] + $cost);
            }

            $previous = $current;
        }

        return 1 - end($previous) / $longest;
    }

    /**
     * The share of the facts of both lists that both hold.
     *
     * @param  list<string>  $first
     * @param  list<string>  $second
     * @return float
     */
    private static function jaccard(array $first, array $second): float
    {
        $first = array_values(array_unique($first));
        $second = array_values(array_unique($second));
        $union = count(array_unique([...$first, ...$second]));

        if ($union === 0) {
            return 0.0;
        }

        return count(array_intersect($first, $second)) / $union;
    }

    // ----------[ Tests ]----------

    /**
     * TestOverlapValidator lists tests that rest on near-identical facts and tests a command test already
     * covers, each with its score, so a removal is a calculated choice.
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
                    new FixtureCase('two tests on the same facts doesOverlap and a test inside a command test is covered', ['tests/Fixtures/TestOverlap'], [
                        [
                            'test_lending_takes_the_book_off_the_bookcase_and_records_the_loan',
                            [
                                'calls run',
                                'reads bus',
                                'runs LendBookCommand',
                                'says book-3',
                                'calls sole',
                                'uses Bookcase',
                                'calls Bookcase::query',
                                'calls sole',
                                'uses Loan',
                                'calls Loan::query',
                                'asserts assertCount',
                                'says 0',
                                'reads books',
                                'asserts assertTrue',
                                'calls isEmpty',
                                'asserts assertSame',
                                'says book-3',
                                'reads book_id',
                            ],
                        ],
                        [
                            'test_a_stacked_book_is_on_the_bookcase',
                            [
                                'calls run',
                                'reads bus',
                                'runs StackBookCommand',
                                'says book-1',
                                'calls sole',
                                'uses Bookcase',
                                'calls Bookcase::query',
                                'asserts assertCount',
                                'says 1',
                                'reads books',
                                'asserts assertSame',
                                'says book-1',
                                'reads id',
                                'reads books',
                                'says 0',
                            ],
                        ],
                        [
                            'test_a_stacked_book_is_the_only_one',
                            [
                                'calls run',
                                'reads bus',
                                'runs StackBookCommand',
                                'says book-2',
                                'calls sole',
                                'uses Bookcase',
                                'calls Bookcase::query',
                                'asserts assertCount',
                                'says 1',
                                'reads books',
                                'asserts assertSame',
                                'says book-2',
                                'reads id',
                                'reads books',
                                'says 0',
                            ],
                        ],
                        [
                            'test_a_lent_book_leaves_the_bookcase',
                            [
                                'calls run',
                                'reads bus',
                                'runs LendBookCommand',
                                'says book-3',
                                'calls sole',
                                'uses Bookcase',
                                'calls Bookcase::query',
                                'asserts assertCount',
                                'says 0',
                                'reads books',
                                'asserts assertTrue',
                                'calls isEmpty',
                            ],
                        ],
                    ]),
                    new FixtureCase('no two machinery or unit tests doesOverlap', ['tests/Fixtures/TestOverlap'], [
                        [
                            'test_lending_takes_the_book_off_the_bookcase_and_records_the_loan',
                            [
                                'calls run',
                                'reads bus',
                                'runs LendBookCommand',
                                'says book-3',
                                'calls sole',
                                'uses Bookcase',
                                'calls Bookcase::query',
                                'calls sole',
                                'uses Loan',
                                'calls Loan::query',
                                'asserts assertCount',
                                'says 0',
                                'reads books',
                                'asserts assertTrue',
                                'calls isEmpty',
                                'asserts assertSame',
                                'says book-3',
                                'reads book_id',
                            ],
                        ],
                        [
                            'test_a_stacked_book_is_on_the_bookcase',
                            [
                                'calls run',
                                'reads bus',
                                'runs StackBookCommand',
                                'says book-1',
                                'calls sole',
                                'uses Bookcase',
                                'calls Bookcase::query',
                                'asserts assertCount',
                                'says 1',
                                'reads books',
                                'asserts assertSame',
                                'says book-1',
                                'reads id',
                                'reads books',
                                'says 0',
                            ],
                        ],
                        [
                            'test_a_stacked_book_is_the_only_one',
                            [
                                'calls run',
                                'reads bus',
                                'runs StackBookCommand',
                                'says book-2',
                                'calls sole',
                                'uses Bookcase',
                                'calls Bookcase::query',
                                'asserts assertCount',
                                'says 1',
                                'reads books',
                                'asserts assertSame',
                                'says book-2',
                                'reads id',
                                'reads books',
                                'says 0',
                            ],
                        ],
                        [
                            'test_a_lent_book_leaves_the_bookcase',
                            [
                                'calls run',
                                'reads bus',
                                'runs LendBookCommand',
                                'says book-3',
                                'calls sole',
                                'uses Bookcase',
                                'calls Bookcase::query',
                                'asserts assertCount',
                                'says 0',
                                'reads books',
                                'asserts assertTrue',
                                'calls isEmpty',
                            ],
                        ],
                    ]),
                ];
            }

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/TestOverlap';

            public function test_two_tests_on_the_same_facts_overlap_and_a_test_inside_a_command_test_is_covered(): void
            {
                $lines = array_map(fn (string $line) => explode("\t", $line), $this->overlapLines());

                $actual = array_map(fn (array $line) => [
                    $line[0],
                    $line[1],
                    self::method($line[2]),
                    self::method($line[3]),
                ], $lines);

                $this->assertSame([
                    [
                        'doesOverlap',
                        '0.87',
                        'test_a_stacked_book_is_on_the_bookcase',
                        'test_a_stacked_book_is_the_only_one',
                    ],
                    [
                        'covered',
                        '0.75',
                        'test_a_lent_book_leaves_the_bookcase',
                        'test_lending_takes_the_book_off_the_bookcase_and_records_the_loan',
                    ],
                ], $actual);
            }

            #[TimeLimit(seconds: 60, reason: 'It reads every machinery and unit test of the project and the domains.')]
            public function test_no_two_machinery_or_unit_tests_overlap(): void
            {
                $lines = $this->overlapLinesIn(self::machineryAndUnitFolders());

                $this->assertNoResults($lines, 'Merge each pair into one test, or remove the one the other holds whole.');
            }

            /**
             * The folders of the tests no entry point owns, machinery and unit tests, of the project and each domain; an
             * entry's test owns its entry, so two of them never doesOverlap.
             *
             * @return list<string>
             */
            private static function machineryAndUnitFolders(): array
            {
                return array_map(static fn (string $folder) => substr($folder, strlen(base_path()) + 1), [
                    ...DomainFileReader::foldersMatching(base_path('tests/Machinery')),
                    ...DomainFileReader::foldersMatching(base_path('tests/Unit')),
                    ...DomainFileReader::foldersMatching(base_path('domain/*/tests/Machinery')),
                    ...DomainFileReader::foldersMatching(base_path('domain/*/tests/Unit')),
                ]);
            }

            /**
             * @return list<string>
             */
            private function overlapLines(): array
            {
                return $this->overlapLinesIn([self::FIXTURE]);
            }

            /**
             * @param  list<string>  $paths
             * @return list<string>
             */
            private function overlapLinesIn(array $paths): array
            {
                $testsByFile = self::validatorFindings(TestOverlapValidator::class, $paths);
                $tests = [];

                foreach ($testsByFile as $path => $fileTests) {
                    foreach ($fileTests as [$method, $facts]) {
                        $tests["{$path}::{$method}"] = $facts;
                    }
                }

                return TestOverlapValidator::overlapLines($tests, TestOverlapValidator::OVERLAP_THRESHOLD);
            }

            /**
             * @param  string  $test
             * @return string
             */
            private static function method(string $test): string
            {
                return substr($test, strrpos($test, '::') + 2);
            }
        };
    }
}
