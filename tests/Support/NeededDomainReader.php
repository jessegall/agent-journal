<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Str;
use LogicException;
use ReflectionClass;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Finds the domains a test of a domain runs with: its own, those it requires, and the optional ones it is marked for.
 */
final readonly class NeededDomainReader
{
    public function __construct(private Container $container) {}

    /**
     * The listed domains the test needs, in boot order. Shared tests and suites awaiting isolation use the full list.
     *
     * @param  class-string  $test
     * @param  list<class-string<Domain>>  $listed
     * @param  bool  $isolatesEveryDomain
     * @return list<class-string<Domain>>
     */
    public function neededBy(string $test, array $listed, bool $isolatesEveryDomain = false): array
    {
        $type = new ReflectionClass($test);
        $owner = self::ownerOf($type, $isolatesEveryDomain);

        if ($owner->isEmpty()) {
            return $listed;
        }

        $domain = $this->container->make($owner->get());
        $optional = self::markedDomainsOf($type, $domain);
        $needed = $this->withRequired([$domain::class, ...$optional], []);

        return array_values(array_intersect($listed, $needed));
    }

    /**
     * The test folders that declare they run with their own domains.
     *
     * @return list<string>
     */
    public static function isolatedTestFolders(): array
    {
        $markers = DomainFileReader::pathsMatching(base_path('domain/*/tests/.isolated-domains'));

        return array_map(dirname(...), $markers);
    }

    /**
     * The domain that owns the test when its suite runs in isolation.
     *
     * @param  ReflectionClass<object>  $test
     * @param  bool  $isolatesEveryDomain
     * @return Option<class-string<Domain>>
     */
    private static function ownerOf(ReflectionClass $test, bool $isolatesEveryDomain): Option
    {
        $root = dirname(__DIR__, 2).'/domain/';
        $file = $test->getFileName();

        if ($file === false || ! str_starts_with($file, $root)) {
            return new None();
        }

        $rootLength = strlen($root);
        $path = substr($file, $rootLength);
        $folder = Str::before($path, '/tests/');
        $testFolder = $root.$folder.'/tests';

        if (! $isolatesEveryDomain && ! in_array($testFolder, self::isolatedTestFolders(), true)) {
            return new None();
        }

        $namespace = str_replace('/', '\\', $folder);
        $name = basename($folder).'Domain';
        $class = "Domain\\{$namespace}\\{$name}";

        return is_a($class, Domain::class, true) ? Option::fromValue($class) : new None();
    }

    /**
     * The test's optional marks, each declared by the domain that owns the test.
     *
     * @param  ReflectionClass<object>  $test
     * @param  Domain  $owner
     * @return list<class-string<Domain>>
     */
    private static function markedDomainsOf(ReflectionClass $test, Domain $owner): array
    {
        $marked = [];

        foreach ($test->getAttributes(RequiresOptionalDomain::class) as $attribute) {
            $marked[] = $attribute->newInstance()->domain;
        }

        $undeclared = array_diff($marked, $owner->dependencies()->optional);

        if ($undeclared !== []) {
            $names = implode(', ', $undeclared);

            throw new LogicException("{$test->getName()} marks {$names}, which its domain does not list as optional.");
        }

        return $marked;
    }

    /**
     * The domains with all they require, those of the required ones too.
     *
     * @param  list<class-string<Domain>>  $domains
     * @param  list<class-string<Domain>>  $known
     * @return list<class-string<Domain>>
     */
    private function withRequired(array $domains, array $known): array
    {
        foreach ($domains as $domain) {
            if (in_array($domain, $known, true)) {
                continue;
            }

            $required = $this->container->make($domain)->dependencies()->required;
            $known = $this->withRequired($required, [...$known, $domain]);
        }

        return $known;
    }
}
