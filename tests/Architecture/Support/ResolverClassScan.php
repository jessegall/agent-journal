<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\Delegates\ModelResolverDelegate;
use App\Support\Resolver\ModelResolver;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Namespace_;
use Spatie\LaravelData\Resolvers\DataValidationRulesResolver;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every class or interface whose name ends in Resolver, by its full name, outside an Attributes namespace, where the
 * attribute that names a resolver lives.
 *
 * @extends ArchitectureValidator<array{line: int, class: string}>
 */
final readonly class ResolverClassScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'resolver-classes-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Namespace_::class) as $namespace) {
            $pieces = $namespace->name?->getParts() ?? [];

            if (in_array('Attributes', $pieces, true)) {
                continue;
            }

            $types = [
                ...NodeIndex::findInstanceOf($namespace->stmts, Class_::class),
                ...NodeIndex::findInstanceOf($namespace->stmts, Interface_::class),
            ];

            foreach ($types as $type) {
                $name = $type->name?->toString();

                if ($name !== null && str_ends_with($name, 'Resolver')) {
                    $found[] = ['line' => $type->getStartLine(), 'class' => implode('\\', $pieces).'\\'.$name];
                }
            }
        }

        return $found;
    }

    // ----------[ Tests ]----------

    /**
     * A resolver resolves exactly one value: every class named Resolver implements App\Support\Resolver\Contracts\Resolver, and
     * its only public methods are resolve(), which takes no arguments, the named static makers that build it, and the
     * methods a contract it implements asks for. A model's target resolver offers its makers instead.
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
                return [new FixtureCase('a resolver that takes arguments and extends no resolver is named', ['tests/Fixtures/Resolvers'], [['line' => 14, 'class' => 'Tests\Fixtures\Resolvers\LabelResolver'], ['line' => 10, 'class' => 'Tests\Fixtures\Resolvers\TaskByNumberResolver']])];
            }

            public function test_a_resolver_that_takes_arguments_and_extends_no_resolver_is_named(): void
            {
                $this->assertSame(
                    ['Tests\\Fixtures\\Resolvers\\TaskByNumberResolver'],
                    self::faultsIn([base_path('tests/Fixtures/Resolvers')]),
                );
            }

            public function test_every_resolver_resolves_one_value_from_nothing(): void
            {
                $this->assertNoResults(self::faultsIn([app_path(), ...DomainFileReader::domainCode()]));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(ResolverClassScan::class, $folders) as $findings) {
                    foreach ($findings as $finding) {
                        if (! self::resolvesOneValue($finding['class'])) {
                            $faults[] = $finding['class'];
                        }
                    }
                }

                sort($faults);

                return $faults;
            }

            /**
             * Whether the class takes its name from the base it extends: a model resolver's delegate, or a rules resolver of
             * Spatie's data validation.
             */
            private static function isNamedByItsBase(string $class): bool
            {
                return Reflector::extendsType($class, ModelResolverDelegate::class)
                    || Reflector::extendsType($class, DataValidationRulesResolver::class);
            }

            /**
             * Whether the name is an interface: a contract resolvers implement, never a resolver of its own.
             */
            private static function isContract(string $class): bool
            {
                return Reflector::exists($class) && Reflector::of($class)->isInterface();
            }

            private static function resolvesOneValue(string $class): bool
            {
                if ($class === Resolver::class || $class === ModelResolver::class || self::isContract($class)) {
                    return true;
                }

                if (self::isNamedByItsBase($class)) {
                    return true;
                }

                if (! Reflector::extendsType($class, Resolver::class)) {
                    return false;
                }

                if (Reflector::extendsType($class, ModelResolver::class)) {
                    return true;
                }

                $type = Reflector::of($class);
                $declared = array_filter($type->methods(), fn (ReflectedMethod $method) => self::isResolvingMethod($type, $method));
                $names = array_values(array_map(fn (ReflectedMethod $method) => $method->name(), $declared));

                return $names === ['resolve'] && $type->method('resolve')->parameters() === [];
            }

            /**
             * Whether the public method is one the resolver answers with of its own: not its constructor, a static maker, a
             * method every resolver has from its base, or a method a contract other than Resolver asks for.
             *
             * @param  Reflector<object>  $type
             */
            private static function isResolvingMethod(Reflector $type, ReflectedMethod $method): bool
            {
                if (! $method->isPublic() || $method->isStatic() || in_array($method->name(), ['__construct', '__invoke'], true)) {
                    return false;
                }

                if ($method->name() === 'resolve') {
                    return true;
                }

                if ($method->declaringClass()->name() === AbstractResolver::class) {
                    return false;
                }

                $contracts = array_filter($type->interfaces(), fn (Reflector $contract) => $contract->name() !== Resolver::class);

                return ! array_any($contracts, fn (Reflector $contract) => $contract->hasMethod($method->name()));
            }
        };
    }
}
