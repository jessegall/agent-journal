<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Resolvers\Resolver;
use ReflectionClass;
use ReflectionMethod;
use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\ResolverClassScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A resolver resolves exactly one thing (rule 149): every class named Resolver extends App\Resolvers\Resolver, and
 * its only public methods are resolve(), which takes no arguments, and the constructor that injects what it needs.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class ResolverClassesTest extends TestCase
{
    public function test_a_resolver_that_takes_arguments_and_extends_no_resolver_is_named(): void
    {
        $this->assertSame(
            ['Tests\\Fixtures\\Resolvers\\TaskByNumberResolver'],
            self::faultsIn([base_path('tests/Fixtures/Resolvers')]),
        );
    }

    public function test_every_resolver_resolves_one_thing_from_nothing(): void
    {
        $this->assertNoResults(self::faultsIn([app_path(), ...DomainFiles::domainCode()]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ScanCache::findingsInFolders(new ResolverClassScan(), $folders) as $findings) {
            foreach ($findings as $finding) {
                if (! self::resolvesOneThing($finding['class'])) {
                    $faults[] = $finding['class'];
                }
            }
        }

        sort($faults);

        return $faults;
    }

    private static function resolvesOneThing(string $class): bool
    {
        if ($class === Resolver::class) {
            return true;
        }

        if (! is_a($class, Resolver::class, true)) {
            return false;
        }

        $own = array_filter(
            new ReflectionClass($class)->getMethods(ReflectionMethod::IS_PUBLIC),
            fn (ReflectionMethod $method) => ! in_array($method->getName(), ['__construct', '__invoke'], true),
        );
        $names = array_values(array_map(fn (ReflectionMethod $method) => $method->getName(), $own));

        return $names === ['resolve'] && new ReflectionMethod($class, 'resolve')->getNumberOfParameters() === 0;
    }
}
