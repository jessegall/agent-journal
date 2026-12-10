<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedMethod;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * A public method of a fluent class that hands back another fluent class switches the chain's subject, and a verb
 * naming an inner subject flattens it. A fluent class, neither a model nor a readonly value, declares a public method
 * returning itself; a getter that ends a chain is named for what it gives back. A file keeps each fluent class it
 * declares with its public methods; faultsOf judges them together.
 *
 * @extends ArchitectureValidator<array{class: string, short: string, methods: list<array{name: string,
 *     returned: string|null, isGetter: bool}>}>
 */
final readonly class FluentChainValidator extends ArchitectureValidator
{
    /**
     * The words of an inner subject a flattened verb carries in its name.
     */
    private const string FLATTENED = '/On(TestHost|HostProcess|Mock)|TestHost(?!$)|MockTurns/';

    /**
     * Verbs that carry a subject's word as the scope verb of that subject itself.
     */
    private const array SCOPE_VERBS = ['runTestHost', 'testHost'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'fluent-chains:1';
    }

    public function paths(): array
    {
        return [base_path('app'), base_path('tests/Support')];
    }

    public function collect(ParsedFile $file): array
    {
        $fluent = [];

        foreach ($file->reflectors() as $type) {
            if (! $type->isClass() || $type->isSubclassOf(Model::class) || $type->isReadOnly()) {
                continue;
            }

            $methods = [];
            $returnsItself = false;

            foreach ($type->declaredPublicInstanceMethods() as $method) {
                $returnsItself = $returnsItself || self::returnsItself($method, $type->name());
                $methods[] = [
                    'name' => $method->name(),
                    'returned' => self::returnedClass($method),
                    'isGetter' => self::isGetter($method->name()),
                ];
            }

            if ($returnsItself) {
                $fluent[] = ['class' => $type->name(), 'short' => $type->shortName(), 'methods' => $methods];
            }
        }

        return $fluent;
    }

    public function validate(array $facts): array
    {
        return self::faultsOf($facts);
    }

    public function message(): string
    {
        return 'Open the inner subject in a closure that receives it:';
    }

    /**
     * Each fault as Class::method and what is wrong with it.
     *
     * @param  array<string, list<array{class: string, short: string, methods: list<array{name: string,
     *     returned: string|null, isGetter: bool}>}>>  $facts
     * @return list<string>
     */
    public static function faultsOf(array $facts): array
    {
        $classes = array_merge([], ...array_values($facts));
        $names = array_column($classes, 'class');
        $faults = [];

        foreach ($classes as $class) {
            foreach ($class['methods'] as $method) {
                $returned = $method['returned'];
                $name = $class['short'].'::'.$method['name'];
                $switches = $returned !== null && $returned !== $class['class'] && in_array($returned, $names, true);

                if ($switches && ! $method['isGetter']) {
                    $faults[] = "{$name} switches the chain to {$returned}";
                }

                $flattens = self::regexMatch(self::FLATTENED, $method['name']) === 1;

                if ($flattens && ! in_array($method['name'], self::SCOPE_VERBS, true)) {
                    $faults[] = "{$name} names an inner subject: open that subject in a scope";
                }
            }
        }

        return $faults;
    }

    private static function returnsItself(ReflectedMethod $method, string $class): bool
    {
        return $method->returnType()
            ->map(fn (DeclaredType $type) => $type->isNamed() && in_array($type->name(), ['self', 'static', $class], true))
            ->getOrElse(false);
    }

    /**
     * A getter that ends a chain is named for what it gives back: a row called by a name, a row of another, a service
     * or a fixture builder; or it is a builder's finish.
     */
    private static function isGetter(string $name): bool
    {
        return str_ends_with($name, 'Called') || str_ends_with($name, 'Of')
            || in_array($name, ['service', 'fixtures', 'finish'], true);
    }

    /**
     * The class the method hands back; none for one of PHP's own types, itself or no single named type.
     */
    private static function returnedClass(ReflectedMethod $method): string|null
    {
        return $method->returnType()
            ->filter(fn (DeclaredType $type) => $type->isNamed()
                && ! $type->isBuiltin()
                && ! in_array($type->name(), ['self', 'static'], true))
            ->map(fn (DeclaredType $type) => $type->className())
            ->getOrElse(null);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('a flattened verb and a switching call are found by name', ['tests/Deprecated/Fixtures/FluentChains'], ['SampleJournal::releaseTurnsOnTestHost names an inner subject: open that subject in a scope', 'SampleJournal::sampleHost switches the chain to Tests\Fixtures\FluentChains\SampleHost'])];
            }
        };
    }
}
