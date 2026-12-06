<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Resolver;
use Tests\Architecture\Support\ResolverClassScan;
use Tests\Support\ScanCache\DomainFiles;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A resolver resolves exactly one value: every class named Resolver implements App\Support\Resolver\Resolver, and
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

    public function test_every_resolver_resolves_one_value_from_nothing(): void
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
                if (! self::resolvesOneValue($finding['class'])) {
                    $faults[] = $finding['class'];
                }
            }
        }

        sort($faults);

        return $faults;
    }

    private static function resolvesOneValue(string $class): bool
    {
        if ($class === Resolver::class) {
            return true;
        }

        if (! Reflector::extendsType($class, Resolver::class)) {
            return false;
        }

        $type = Reflector::of($class);
        $declared = array_filter(
            $type->methods(),
            fn (ReflectedMethod $method) => $method->isPublic()
                && ! in_array($method->name(), ['__construct', '__invoke'], true),
        );
        $names = array_values(array_map(fn (ReflectedMethod $method) => $method->name(), $declared));

        return $names === ['resolve'] && $type->method('resolve')->parameters() === [];
    }
}
