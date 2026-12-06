<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\States\Engine\Enums\TypeShape;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Resolver;
use App\Support\Resolver\ScopedRecords;
use Tests\Architecture\Support\ResolverStaticCallScan;
use Tests\Fixtures\ResolverDependencies\WordLengthResolver;
use Tests\Support\ScanCache\DomainFiles;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A resolver gets the resolvers it uses in its constructor, through #[Resolver] or a factory, never by calling another
 * resolver's maker or withScope() inside its own methods.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class ResolverDependenciesTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ResolverDependencies';

    public function test_a_resolver_made_inside_a_resolver_method_is_found_and_one_from_a_factory_is_not(): void
    {
        $found = self::resolverBuildsIn([base_path(self::FIXTURES)]);

        $this->assertSame([self::FIXTURES.'/SentenceLengthResolver.php:29' => WordLengthResolver::class.'::forWord'], $found);
    }

    public function test_no_resolver_makes_another_resolver_inside_its_methods(): void
    {
        $folders = [app_path(), ...DomainFiles::domainCode()];

        $this->assertNoResults(self::resolverBuildsIn($folders), 'Inject the resolver through the constructor.');
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, string>
     */
    private static function resolverBuildsIn(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new ResolverStaticCallScan(), $folders) as $path => $findings) {
            foreach ($findings as $finding) {
                if (self::isResolverBuiltInsideResolver($finding)) {
                    $relativePath = str_replace(base_path().'/', '', $path);
                    $location = $relativePath.':'.$finding['line'];
                    $found[$location] = $finding['calledClass'].'::'.$finding['calledMethod'];
                }
            }
        }

        return $found;
    }

    /**
     * @param  array{line: int, class: string, method: string, calledClass: string, calledMethod: string}  $finding
     */
    private static function isResolverBuiltInsideResolver(array $finding): bool
    {
        if (! Reflector::extendsType($finding['class'], Resolver::class)) {
            return false;
        }

        if (! Reflector::extendsType($finding['calledClass'], Resolver::class)) {
            return false;
        }

        return self::returnsResolver($finding['calledClass'], $finding['calledMethod']);
    }

    /**
     * @param  class-string  $class
     */
    private static function returnsResolver(string $class, string $method): bool
    {
        $type = Reflector::of($class)->method($method)->returnType();

        if ($type->isEmpty()) {
            return false;
        }

        return self::namesResolver($type->get(), $class);
    }

    /**
     * Whether the type names a resolver; self and static name the class the maker belongs to.
     */
    private static function namesResolver(DeclaredType $type, string $class): bool
    {
        $names = $type->names();

        if ($type->shape === TypeShape::Intersection) {
            $names = array_map(self::nameOf(...), $type->members);
        }

        $classes = [];

        foreach ($names as $name) {
            $classes[] = in_array($name, ['self', 'static'], true) ? $class : $name;
        }

        return array_any($classes, self::isResolverClass(...)) || in_array(ScopedRecords::class, $classes, true);
    }

    private static function isResolverClass(string $name): bool
    {
        return Reflector::extendsType($name, Resolver::class);
    }

    private static function nameOf(DeclaredType $member): string
    {
        return $member->name();
    }
}
