<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Illuminate\Contracts\Foundation\Application;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use Throwable;

/**
 * The tests a validator holds beside its fixture cases, for what a fixture case cannot say: a validator's tests()
 * gives an anonymous class extending this one, and ArchitectureTest runs every test_ method of it.
 *
 * @template TFact
 */
abstract class ArchitectureValidatorTestCase extends Assert
{
    use ArchitectureAssertions;

    /**
     * The application the architecture test runs in, as a test case holds it.
     */
    protected readonly Application $app;

    /**
     * @param  ArchitectureValidator<TFact>  $validator
     */
    public function __construct(protected readonly ArchitectureValidator $validator)
    {
        $this->app = app();
    }

    /**
     * Counts assertions a test made by hand; the architecture test that runs the class counts its own.
     */
    protected function addToAssertionCount(int $count): void {}

    /**
     * Runs every test of the class, each data set of a test with a data provider apart, and gives what failed: one
     * line per failed test, naming it and saying why.
     *
     * @return list<string>
     */
    public function failures(): array
    {
        $failures = [];

        foreach ($this->testMethods() as $method) {
            foreach ($this->dataSetsOf($method) as $set => $arguments) {
                try {
                    $method->invokeArgs($this, $arguments);
                } catch (Throwable $failure) {
                    $failures[] = "{$method->getName()}{$set}: ".$failure::class.": {$failure->getMessage()}";
                }
            }
        }

        return $failures;
    }

    /**
     * @return list<ReflectionMethod>
     */
    private function test_methods(): array
    {
        $methods = new ReflectionClass($this)->getMethods(ReflectionMethod::IS_PUBLIC);

        return array_values(array_filter($methods, self::isTest(...)));
    }

    private static function isTest(ReflectionMethod $method): bool
    {
        return str_starts_with($method->getName(), 'test_');
    }

    /**
     * Each data set the test runs with, by its name; one set without arguments for a test with no data provider.
     *
     * @return array<string, list<mixed>>
     */
    private function dataSetsOf(ReflectionMethod $method): array
    {
        $providers = $method->getAttributes(DataProvider::class);

        if ($providers === []) {
            return ['' => []];
        }

        $sets = [];

        foreach ($providers as $provider) {
            $name = $provider->newInstance()->methodName();

            foreach (new ReflectionMethod($this, $name)->invoke($this) as $key => $arguments) {
                $sets[" with data set \"{$key}\""] = array_values($arguments);
            }
        }

        return $sets;
    }
}
