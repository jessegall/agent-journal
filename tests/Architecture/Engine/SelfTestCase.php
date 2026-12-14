<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Illuminate\Contracts\Foundation\Application;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\ExpectationFailedException;
use ReflectionClass;
use ReflectionMethod;
use Throwable;

/**
 * The tests a rule or a tool holds in its own file, for what its fixtures cannot say: ArchitectureTest runs every
 * test_ method of the anonymous class its tests() gives, with setUp() before and tearDown() after each.
 */
abstract class SelfTestCase extends Assert
{
    use ArchitectureAssertions;

    /**
     * The application the architecture test runs in, as a test case holds it.
     */
    protected readonly Application $app;

    /**
     * The exception class the running test expects to be thrown; none when it expects none.
     *
     * @var class-string<Throwable>|null
     */
    private string|null $expectedException = null;

    public function __construct()
    {
        $this->app = app();
    }

    /**
     * Prepares one test; a test class overrides it as it would a test case's.
     */
    protected function setUp(): void {}

    /**
     * Cleans up after one test; a test class overrides it as it would a test case's.
     */
    protected function tearDown(): void {}

    /**
     * Says the running test must throw an exception of this class; it passes only when one comes.
     *
     * @param  class-string<Throwable>  $class
     */
    protected function expectException(string $class): void
    {
        $this->expectedException = $class;
    }

    /**
     * Whether the class holds a test at all.
     */
    public function hasTests(): bool
    {
        return $this->selfTests() !== [];
    }

    /**
     * Runs every test of the class, each data set of a test with a data provider apart, and gives what failed: one
     * line per failed test, naming it and saying why.
     *
     * @return list<string>
     */
    public function failures(): array
    {
        $failures = [];

        foreach ($this->selfTests() as $method) {
            foreach ($this->dataSetsOf($method) as $set => $arguments) {
                $this->expectedException = null;

                $countBefore = self::getCount();

                try {
                    $this->setUp();

                    $method->invokeArgs($this, $arguments);

                    if ($this->expectedException !== null) {
                        $failures[] = "{$method->getName()}{$set}: expected {$this->expectedException} to be thrown";
                    }

                    if (self::getCount() === $countBefore) {
                        $failures[] = "{$method->getName()}{$set}: checks nothing";
                    }
                } catch (Throwable $failure) {
                    if (! $this->isExpected($failure)) {
                        $failures[] = "{$method->getName()}{$set}: ".self::reasonOf($failure);
                    }
                } finally {
                    $this->tearDown();
                }
            }
        }

        return $failures;
    }

    /**
     * Whether the test expected an exception of the failure's class.
     */
    private function isExpected(Throwable $failure): bool
    {
        return $this->expectedException !== null && $failure instanceof $this->expectedException;
    }

    /**
     * @return list<ReflectionMethod>
     */
    private function selfTests(): array
    {
        $methods = new ReflectionClass($this)->getMethods(ReflectionMethod::IS_PUBLIC);

        return array_values(array_filter($methods, self::isTest(...)));
    }

    /**
     * @param  ReflectionMethod  $method
     * @return bool
     */
    private static function isTest(ReflectionMethod $method): bool
    {
        return str_starts_with($method->getName(), 'test_');
    }

    /**
     * Each data set the test runs with, by its name; one set without arguments for a test with no data provider.
     *
     * @param  ReflectionMethod  $method
     * @return array<string, list<mixed>>
     */
    private function dataSetsOf(ReflectionMethod $method): array
    {
        $providers = $method->getAttributes(DataProvider::class);

        if ($providers === []) {
            return [
                '' => [],
            ];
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

    /**
     * What a failed test says: its class and message, and for a failed comparison what differed.
     */
    private static function reasonOf(Throwable $failure): string
    {
        $difference = $failure instanceof ExpectationFailedException ? $failure->getComparisonFailure()?->getDiff() : null;

        return $failure::class.": {$failure->getMessage()}".($difference === null ? '' : "\n{$difference}");
    }
}
