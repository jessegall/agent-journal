<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Tests that prove nothing of their own: two with other names that do exactly the same, and one whose facts a command
 * test holds whole. Per file it gives each test method of enough facts with them: the commands it runs, the classes it uses,
 * its values and its assertions.
 *
 * @extends CodeValidator<array{string, list<string>}>
 */
final readonly class TestOverlapValidator extends CodeValidator
{
    /**
     * The fewest facts a test needs before it is compared.
     */
    private const int SMALLEST_SET = 4;

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'test-overlap:8';
    }

    /**
     * The folders that hold tests.
     */
    #[Override]
    public function paths(): array
    {
        return self::testFolders();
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
                $tests[] = [$method->name->toString(), $facts];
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
        return 'Remove the test that proves nothing of its own, or let it prove what its name says.';
    }

    /**
     * The copied and the covered tests, each on a line with the test that already proves the same.
     *
     * @param  array<string, list<array{string, list<string>}>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $tests = [];

        foreach ($facts as $path => $fileTests) {
            $relative = ltrim(substr($path, strlen(base_path())), '/');

            foreach ($fileTests as [$method, $testFacts]) {
                $tests["{$relative}::{$method}"] = $testFacts;
            }
        }

        return [...self::copies($tests), ...self::coveredByCommandTests($tests)];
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

        $written = [...$method->attrGroups, ...$method->stmts ?? []];

        foreach (NodeIndex::find($written, static fn (Node $node) => true) as $node) {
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

            if ($node instanceof ConstFetch) {
                $facts[] = "says {$node->name->toString()}";
            }

            if ($node instanceof Variable && is_string($node->name) && $node->name !== 'this') {
                $facts[] = "names {$node->name}";
            }

            if ($node instanceof PropertyFetch && $node->name instanceof Identifier) {
                $facts[] = "reads {$node->name->toString()}";
            }

            if ($node instanceof MethodCall && $node->name instanceof Identifier) {
                $name = $node->name->toString();

                $facts[] = str_starts_with($name, 'assert') ? "asserts {$name}" : "calls {$name}";
            }

            // The values a test is handed set its cases apart: two refusals of different inputs are no copies.
            if ($node instanceof String_ || $node instanceof Int_ || $node instanceof Float_) {
                $facts[] = "says {$node->value}";
            }
        }

        return $facts;
    }

    /**
     * Each test with the same facts in the same order as an earlier one with another name. Twins with one name, such as
     * those of two drivers, each prove their own class.
     *
     * @param  array<string, list<string>>  $tests
     * @return list<string>
     */
    private static function copies(array $tests): array
    {
        $firsts = [];
        $lines = [];

        foreach ($tests as $name => $facts) {
            $key = implode("\n", $facts);
            $first = $firsts[$key] ?? $name;

            if (Str::after($first, '::') !== Str::after($name, '::')) {
                $lines[] = "{$name}\tdoes the same as {$first}";
            }

            $firsts[$key] = $first;
        }

        return $lines;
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
                    $lines[] = "{$name}\tproves nothing beside {$commandTest}";
                }
            }
        }

        return $lines;
    }

    /**
     * Whether the test sits in a command test folder.
     */
    private static function isCommandTest(string $name): bool
    {
        return preg_match('#(^|/)Commands/[^/]+Test\.php::#', $name) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            private const string FIXTURES = 'tests/Fixtures/TestOverlap';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $bookcase = self::FIXTURES.'/Feature/BookcaseTest.php::test_a';
                $lending = self::FIXTURES.'/Commands/LendBookTest.php::test_lending';

                $copy = "{$bookcase}_stacked_book_is_the_only_one\tdoes the same as "
                    ."{$bookcase}_stacked_book_is_on_the_bookcase";

                $covered = "{$bookcase}_lent_book_leaves_the_bookcase\tproves nothing beside "
                    ."{$lending}_takes_the_book_off_the_bookcase_and_records_the_loan";

                $name = 'a copy of another test of its class and a test inside a command test are found';

                return [new FixtureCase($name, [self::FIXTURES], [$copy, $covered])];
            }
        };
    }
}
