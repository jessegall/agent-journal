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
use ReflectionAttribute;
use ReflectionClass;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Finds the domains a test of a domain runs with: its own, those it requires, and the optional ones it is marked for.
 */
final readonly class NeededDomainReader
{
    public function __construct(private Container $container) {}

    /**
     * The listed domains the test needs, in boot order. A test outside the domains gets the whole list.
     *
     * @param  class-string  $test
     * @param  list<class-string<Domain>>  $listed
     * @return list<class-string<Domain>>
     */
    public function neededBy(string $test, array $listed): array
    {
        $type = new ReflectionClass($test);

        self::assertAttributesExist($type);

        $owner = self::ownerOf($type);

        if ($owner->isEmpty()) {
            return $listed;
        }

        $domain = $this->container->make($owner->get());
        $optional = self::markedDomainsOf($type, $domain);
        $needed = $this->withRequired([$domain::class, ...$optional], []);

        return array_values(array_intersect($listed, $needed));
    }

    /**
     * The test folders that run with only the domains each test needs.
     *
     * @return list<string>
     */
    public static function isolatedTestFolders(): array
    {
        return [
            ...DomainFileReader::domainFolders('tests'),
            ...DomainFileReader::foldersMatching(base_path('domain/Core/*/tests')),
        ];
    }

    /**
     * The domain that owns the test; none for a test outside the domains.
     *
     * @param  ReflectionClass<object>  $test
     * @return Option<class-string<Domain>>
     */
    private static function ownerOf(ReflectionClass $test): Option
    {
        $root = dirname(__DIR__, 2).'/domain/';
        $file = $test->getFileName();

        if ($file === false || ! str_starts_with($file, $root)) {
            return new None();
        }

        $rootLength = strlen($root);
        $path = substr($file, $rootLength);
        $folder = Str::before($path, '/tests/');

        $namespace = str_replace('/', '\\', $folder);
        $name = basename($folder).'Domain';
        $class = "Domain\\{$namespace}\\{$name}";

        return is_a($class, Domain::class, true) ? Option::fromValue($class) : new None();
    }

    /**
     * The optional domains the test, a trait it uses or the class it tests is marked for, each declared by the domain
     * that owns the test.
     *
     * @param  ReflectionClass<object>  $test
     * @param  Domain  $owner
     * @return list<class-string<Domain>>
     */
    private static function markedDomainsOf(ReflectionClass $test, Domain $owner): array
    {
        $marked = self::marksOf($test);

        foreach (self::subjectsOf($test) as $subject) {
            $marked = [...$marked, ...self::marksOf($subject)];
        }

        $undeclared = array_diff($marked, $owner->dependencies()->optional);

        if ($undeclared !== []) {
            $names = implode(', ', $undeclared);

            throw new LogicException("{$test->getName()} marks {$names}, which its domain does not list as optional.");
        }

        return $marked;
    }

    /**
     * The domains the class is marked for as optional ones.
     *
     * @param  ReflectionClass<object>  $class
     * @return list<class-string<Domain>>
     */
    private static function marksOf(ReflectionClass $class): array
    {
        return array_map(
            static fn (ReflectionAttribute $mark): string => $mark->newInstance()->domain,
            $class->getAttributes(RequiresOptionalDomain::class),
        );
    }

    /**
     * Fails for an attribute, or a class named in one, that does not exist, as a forgotten import gives: PHP says nothing
     * of it, and the marks of that class would not count.
     *
     * @param  ReflectionClass<object>  $test
     */
    private static function assertAttributesExist(ReflectionClass $test): void
    {
        foreach ($test->getAttributes() as $attribute) {
            $texts = array_filter([$attribute->getName(), ...$attribute->getArguments()], is_string(...));
            $names = array_filter($texts, static fn (string $text): bool => str_contains($text, '\\'));

            foreach (array_filter($names, self::isUnknown(...)) as $name) {
                throw new LogicException("{$test->getName()} names {$name}, which does not exist: import the class.");
            }
        }
    }

    /**
     * Whether nothing goes by the name.
     */
    private static function isUnknown(string $name): bool
    {
        return ! class_exists($name) && ! interface_exists($name) && ! trait_exists($name);
    }

    /**
     * The classes the test names in its attributes as what it tests, and the traits it uses.
     *
     * @param  ReflectionClass<object>  $test
     * @return list<ReflectionClass<object>>
     */
    private static function subjectsOf(ReflectionClass $test): array
    {
        $traits = array_values(class_uses_recursive($test->getName()));
        $subjects = array_map(static fn (string $trait): ReflectionClass => new ReflectionClass($trait), $traits);

        foreach ($test->getAttributes() as $attribute) {
            $isMark = $attribute->getName() === RequiresOptionalDomain::class;
            $named = $isMark ? [] : array_filter($attribute->getArguments(), is_string(...));

            foreach (array_filter($named, class_exists(...)) as $class) {
                $subjects[] = new ReflectionClass($class);
            }
        }

        return $subjects;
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
