<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Reflection\Reflector;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Data;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Finds a method outside a value class that builds the value class it returns from its parameters alone, so it belongs
 * on that class as a named constructor. Left out: a method a parent or contract sets, an object handing out its values
 * as one, and one its value's module could not hold without naming another module.
 *
 * @extends CodeValidator<string>
 */
final readonly class ValueConstructorScan extends CodeValidator
{
    /**
     * The folders a Data, Dto or Resource lives in.
     */
    private const array VALUE_FOLDERS = [
        'Data',
        'Dto',
        'Resources',
    ];

    /**
     * Methods whose answer a contract outside the class sets: a model's own resource, a command handler's
     * result and an invokable entry such as a controller or a loader.
     */
    private const array CONTRACT_METHODS = [
        'asResource',
        'handle',
        '__invoke',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'value-constructors-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\Class_::class) as $class) {
            if ($class->namespacedName === null || self::isValueClass($class->namespacedName)) {
                continue;
            }

            $className = $class->namespacedName->toString();

            foreach ($class->getMethods() as $method) {
                if (self::isSetByContract($className, $method) || self::crossesModules($class->namespacedName, $method)) {
                    continue;
                }

                $built = self::builtValueOf($method);

                if ($built !== null) {
                    $findings[] = "{$method->getStartLine()} {$class->name}::{$method->name} builds {$built}";
                }
            }
        }

        return $findings;
    }

    /**
     * The short name of the value class the method returns and builds itself, null when it builds none.
     */
    private static function builtValueOf(Stmt\ClassMethod $method): string|null
    {
        $returned = $method->returnType;

        if (! $returned instanceof Name || ! self::isValueClass($returned)) {
            return null;
        }

        if (NodeIndex::findFirst($method->stmts ?? [], self::usesCurrentClass(...)) !== null) {
            return null;
        }

        $returns = NodeIndex::findInstanceOf($method->stmts ?? [], Stmt\Return_::class);

        foreach ($returns as $return) {
            if (self::buildsClass($return->expr, $returned, $method)) {
                return $returned->getLast();
            }
        }

        return null;
    }

    /**
     * Whether a parent class or an interface declares the method, or a contract outside the class sets its answer.
     */
    private static function isSetByContract(string $className, Stmt\ClassMethod $method): bool
    {
        $name = $method->name->toString();

        if (in_array($name, self::CONTRACT_METHODS, true)) {
            return true;
        }

        if (! ParsedFile::isExistingClass($className)) {
            return false;
        }

        $class = ParsedFile::reflectionOf($className);
        $parents = array_slice($class->classAndParents(), 1);

        return array_any([
            ...$parents,
            ...$class->interfaces(),
        ], static fn (Reflector $declarer) => $declarer->hasMethod($name));
    }

    /**
     * Whether the node uses the method's own object or class: $this, or a call of self::, static:: or parent::. Such
     * a method hands out its object's values, such as $switch->options(), or does work of its class.
     */
    private static function usesCurrentClass(Node $node): bool
    {
        if ($node instanceof Expr\Variable) {
            return $node->name === 'this';
        }

        if ($node instanceof Expr\StaticCall && $node->class instanceof Name) {
            return in_array($node->class->toLowerString(), ['self', 'static', 'parent'], true);
        }

        return false;
    }

    /**
     * Whether the method builds a value class of another module from types that module may not name: moved there, the
     * value class would name a domain from core, or another domain from a domain.
     */
    private static function crossesModules(Name $class, Stmt\ClassMethod $method): bool
    {
        $returned = $method->returnType;
        $classModule = self::moduleOf($class);

        if (! $returned instanceof Name || self::moduleOf($returned) === $classModule) {
            return false;
        }

        $names = NodeIndex::findInstanceOf([$method], Name\FullyQualified::class);
        $valueModule = self::moduleOf($returned);

        return array_any($names, static fn (Name $name) => self::isOutOfReach(self::moduleOf($name), $valueModule));
    }

    /**
     * Whether a class of the value's module may not name a class of this module: core names no domain, and a domain
     * names no other domain unless it requires it, which a syntax tree does not show.
     */
    private static function isOutOfReach(string $module, string $valueModule): bool
    {
        return $module !== $valueModule && $module !== 'App';
    }

    /**
     * Core, or the one domain a class belongs to: App, or Domain\Tasks for every class of the Tasks domain.
     */
    private static function moduleOf(Name $name): string
    {
        $segments = $name->getParts();

        if ($segments[0] === 'Domain' && isset($segments[1])) {
            return "Domain\\{$segments[1]}";
        }

        return $segments[0];
    }

    /**
     * @param  Expr|null  $expression
     * @param  Name  $class
     * @param  Stmt\ClassMethod  $method
     * @return bool
     */
    private static function buildsClass(Expr|null $expression, Name $class, Stmt\ClassMethod $method): bool
    {
        if ($expression instanceof Expr\New_ && $expression->class instanceof Name) {
            return $expression->args !== [] && $expression->class->toString() === $class->toString();
        }

        if ($expression instanceof Expr\StaticCall && $expression->class instanceof Name) {
            $isFrom = $expression->name instanceof Node\Identifier && $expression->name->toString() === 'from';

            return $isFrom && ! self::isGivenOneValue($expression, $method) && $expression->class->toString() === $class->toString();
        }

        return false;
    }

    /**
     * Whether from() is handed one value that a maker of the value class turns into it, such as a model, in place or in
     * a local that holds no list of values.
     */
    private static function isGivenOneValue(Expr\StaticCall $from, Stmt\ClassMethod $method): bool
    {
        $argument = $from->args[0] ?? null;
        $given = $argument instanceof Node\Arg ? $argument->value : null;

        if ($given instanceof Expr\Variable) {
            $assignments = NodeIndex::findInstanceOf($method->stmts ?? [], Expr\Assign::class);

            $given = array_find(
                $assignments,
                static fn (Expr\Assign $assignment): bool => $assignment->var instanceof Expr\Variable && $assignment->var->name === $given->name,
            )?->expr;
        }

        return $given !== null && ! $given instanceof Expr\Array_;
    }

    /**
     * @param  Name  $name
     * @return bool
     */
    private static function isValueClass(Name $name): bool
    {
        $folders = array_intersect($name->getParts(), self::VALUE_FOLDERS);

        return $folders !== [];
    }

    // ----------[ Tests ]----------

    /**
     * A Data, Dto or Resource is built only by its own named constructors: a method outside the value class that builds
     * one from its parameters alone moves onto the value class.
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
                    new FixtureCase('a method building a value with new or from is found and its constructor is not', [
                        'tests/Fixtures/ValueConstructors/TallyCounter.php',
                        'tests/Fixtures/ValueConstructors/Data/Tally.php',
                    ], [
                        '18 TallyCounter::built builds Tally',
                        '23 TallyCounter::filled builds Tally',
                    ]),
                ];
            }

            /**
             * The advice.
             */
            private const string ADVICE = 'Move it onto its value class as a named constructor, such as PlanProgress::ofTasks($progress).';

            #[TimeLimit(seconds: 20, reason: 'It scans PHP source across app and every installed domain.')]
            public function test_no_class_builds_a_value_class_outside_it(): void
            {
                $folders = [
                    base_path('app'),
                    ...DomainFileReader::domainCode(),
                ];

                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(ValueConstructorScan::class, $folders) as $path => $lines) {
                    $relative = substr($path, strlen(base_path()) + 1);

                    foreach ($lines as $line) {
                        $faults[] = "{$relative}:{$line}";
                    }
                }

                $this->assertNoResults($faults, self::ADVICE);
            }

            public function test_a_method_building_a_value_with_new_or_from_is_found_and_its_constructor_is_not(): void
            {
                $counter = base_path('tests/Fixtures/ValueConstructors/TallyCounter.php');
                $tally = base_path('tests/Fixtures/ValueConstructors/Data/Tally.php');
                $findings = CodeValidatorRegistry::findingsByFile(ValueConstructorScan::class, [$counter, $tally]);
                $methods = array_map(static fn (string $finding) => explode(' ', $finding)[1], $findings[$counter]);

                $this->assertSame(['TallyCounter::built', 'TallyCounter::filled'], $methods);
                $this->assertSame([], $findings[$tally] ?? []);
            }
        };
    }
}
