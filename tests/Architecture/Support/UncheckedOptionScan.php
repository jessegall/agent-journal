<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Resolver\Attributes\Optional;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds the optional resolver properties whose option is only ever read with get(): the class never asks whether the
 * record is there, so the resolver is not optional at all.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class UncheckedOptionScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'unchecked-option-1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach (self::optionalPropertiesOf($class) as $property) {
                $calls = self::callsOnOptionOf($class, $property);

                if ($calls !== [] && array_unique($calls) === ['get']) {
                    $found[] = self::faultOf($property);
                }
            }
        }

        return $found;
    }

    public static function faultOf(string $property): string
    {
        return "\${$property} is optional but only read with get(): drop #[Optional] or ask whether the record is there";
    }

    /**
     * @return list<string>
     */
    private static function optionalPropertiesOf(Class_ $class): array
    {
        $constructor = $class->getMethod('__construct');
        $parameters = $constructor === null ? [] : $constructor->params;

        return array_values(array_map(self::nameOf(...), array_filter($parameters, self::isOptional(...))));
    }

    private static function isOptional(Param $parameter): bool
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() === Optional::class) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function nameOf(Param $parameter): string
    {
        return $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
    }

    /**
     * The names of the methods called on the option the property resolves, straight on resolve() or on a variable it
     * was assigned to.
     *
     * @return list<string>
     */
    private static function callsOnOptionOf(Class_ $class, string $property): array
    {
        $variables = [];

        foreach (NodeIndex::findInstanceOf($class->stmts, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && is_string($assign->var->name) && self::resolves($assign->expr, $property)) {
                $variables[] = $assign->var->name;
            }
        }

        $calls = [];

        foreach (NodeIndex::findInstanceOf($class->stmts, MethodCall::class) as $call) {
            $holder = $call->var;
            $isOnVariable = $holder instanceof Variable && in_array($holder->name, $variables, true);

            if ($call->name instanceof Identifier && ($isOnVariable || self::resolves($holder, $property))) {
                $calls[] = $call->name->toString();
            }
        }

        return $calls;
    }

    /**
     * Whether the expression is $this-><property>->resolve().
     */
    private static function resolves(mixed $expression, string $property): bool
    {
        if (! $expression instanceof MethodCall || ! $expression->name instanceof Identifier) {
            return false;
        }

        $holder = $expression->var;
        $isProperty = $holder instanceof PropertyFetch
            && $holder->name instanceof Identifier
            && $holder->name->toString() === $property;

        return $isProperty && $expression->name->toString() === 'resolve';
    }

    // ----------[ Tests ]----------

    /**
     * An optional resolver is one whose class asks whether the record is there. A class that only reads the option with
     * get() treats the record as always there, so the resolver is a plain one and #[Optional] goes.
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
                return [new FixtureCase('an option only read with get is found and a checked one passes', ['tests/Fixtures/UncheckedOptions'], ['$note is optional but only read with get(): drop #[Optional] or ask whether the record is there']), new FixtureCase('no class reads an optional resolver only with get', ['tests/Fixtures/UncheckedOptions'], ['$note is optional but only read with get(): drop #[Optional] or ask whether the record is there'])];
            }

            private const string FIXTURES = 'tests/Fixtures/UncheckedOptions';

            public function test_an_option_only_read_with_get_is_found_and_a_checked_one_passes(): void
            {
                $found = self::findingsIn([base_path(self::FIXTURES)]);

                $this->assertSame([self::fixtureFinding('UncheckedNoteReader.php', 'note')], $found);
            }

            public function test_no_class_reads_an_optional_resolver_only_with_get(): void
            {
                $this->assertNoResults(self::findingsIn([app_path(), ...DomainFileReader::domainCode()]));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function findingsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(UncheckedOptionScan::class, $folders) as $path => $faults) {
                    foreach ($faults as $fault) {
                        $found[] = self::relativeOf($path).': '.$fault;
                    }
                }

                sort($found);

                return $found;
            }

            private static function relativeOf(string $path): string
            {
                $root = base_path().'/';

                return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
            }

            private static function fixtureFinding(string $file, string $option): string
            {
                return self::FIXTURES."/{$file}: ".UncheckedOptionScan::faultOf($option);
            }
        };
    }
}
