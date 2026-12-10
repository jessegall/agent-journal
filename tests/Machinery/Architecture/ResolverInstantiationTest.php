<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\CallbackResolver;
use App\Support\Resolver\Contracts\Resolver;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ResolverInstantiationScan;
use Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A resolver is made by its named maker through the resolver factory, so its constructor gets what it uses injected;
 * only a callback resolver and the anonymous classes of the record makers are made with new.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class ResolverInstantiationTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ResolverInstantiation';

    public function test_a_resolver_made_with_new_is_found_and_one_the_factory_makes_is_not(): void
    {
        $found = self::resolversMadeWithNewIn([base_path(self::FIXTURES)]);

        $this->assertSame(['NoteCount.php:18' => NoteCountResolver::class], $found);
    }

    public function test_no_code_makes_a_resolver_with_new(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::resolversMadeWithNewIn($folders), 'Make a resolver through its named maker.');
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, string>
     */
    private static function resolversMadeWithNewIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(ResolverInstantiationScan::class, $folders) as $path => $findings) {
            foreach ($findings as $finding) {
                if (self::isResolverMadeWithNew($finding['class'])) {
                    $location = basename($path).':'.$finding['line'];
                    $found[$location] = $finding['class'];
                }
            }
        }

        return $found;
    }

    private static function isResolverMadeWithNew(string $class): bool
    {
        if ($class === CallbackResolver::class) {
            return false;
        }

        return Reflector::extendsType($class, Resolver::class);
    }
}
