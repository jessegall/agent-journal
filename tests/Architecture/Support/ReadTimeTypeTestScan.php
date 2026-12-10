<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Continue_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\If_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Finds loops that skip registered class names based on a type check.
 *
 * @extends ArchitectureValidator<array{line: int}>
 */
final readonly class ReadTimeTypeTestScan extends ArchitectureValidator
{
    private const array TYPE_VALIDATIONS = ['is_subclass_of', 'is_a'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'read-time-type-check-3';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Foreach_::class) as $loop) {
            $first = $loop->stmts[0] ?? null;

            $entry = $loop->valueVar;

            if ($first instanceof If_ && $entry instanceof Variable && self::skipsOnType($first, $entry)) {
                $results[] = ['line' => $first->getStartLine()];
            }
        }

        return $results;
    }

    private static function skipsOnType(If_ $validation, Variable $entry): bool
    {
        $skips = count($validation->stmts) === 1 && $validation->stmts[0] instanceof Continue_;
        $condition = $validation->cond instanceof BooleanNot ? $validation->cond->expr : $validation->cond;

        return $skips && self::validatesTypeOf($condition, $entry);
    }

    private static function validatesTypeOf(Node $condition, Variable $entry): bool
    {
        if (! $condition instanceof FuncCall && ! $condition instanceof StaticCall) {
            return false;
        }

        $checked = $condition->args[0]->value ?? null;

        return $checked instanceof Variable && $checked->name === $entry->name && self::isTypeValidation($condition);
    }

    private static function isTypeValidation(FuncCall|StaticCall $condition): bool
    {
        if ($condition instanceof FuncCall) {
            return $condition->name instanceof Node\Name
                && in_array($condition->name->toString(), self::TYPE_VALIDATIONS, true);
        }

        return $condition->class instanceof Node\Name
            && $condition->class->toString() === Reflector::class
            && $condition->name instanceof Node\Identifier
            && in_array($condition->name->toString(), ['extendsType', 'matchesType'], true);
    }

    // ----------[ Tests ]----------

    /**
     * What a registry holds is checked when it is registered, so a wrong entry fails at boot: no loop over registered
     * entries skips the ones of the wrong type when it reads them.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a loop that skips class names of the wrong type is listed and one that skips on a value or an object is not', ['tests/Deprecated/Fixtures/RegisteredTypesChecked/TabReader.php', 'tests/Deprecated/Fixtures/RegisteredTypesChecked'], [['line' => 20]])];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_loop_skips_entries_of_the_wrong_type_when_it_reads_them(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->skipsIn($folders), 'Check the type where the entry is registered: ');
            }

            public function test_a_loop_that_skips_class_names_of_the_wrong_type_is_listed_and_one_that_skips_on_a_value_or_an_object_is_not(): void
            {
                $this->assertSame(['tests/Deprecated/Fixtures/RegisteredTypesChecked/TabReader.php:20'], $this->skipsIn([base_path('tests/Deprecated/Fixtures/RegisteredTypesChecked')]));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function skipsIn(array $folders): array
            {
                $locations = [];

                foreach (ArchitectureTester::findingsInFolders(ReadTimeTypeTestScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $locations[] = str_replace(base_path().'/', '', $path).":{$result['line']}";
                    }
                }

                return $locations;
            }
        };
    }
}
