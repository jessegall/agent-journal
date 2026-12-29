<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Domains whose dependencies(), required and optional alike, lead back to one of them: a domain stands on others,
 * never on itself. Each fault is "path:line<TAB>Domains depend on each other: First -> Second -> First".
 *
 * @phpstan-type Fact array{domain: string, depends: list<string>, location: string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class DomainCycleValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'domain-cycle:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! DomainDependencyReader::isDomain($class)) {
                continue;
            }

            $named = [...DomainDependencyReader::requiredOf($class), ...DomainDependencyReader::optionalOf($class)];

            $facts[] = [
                'domain' => $class->namespacedName?->toString() ?? '',
                'depends' => array_map(self::classOf(...), $named),
                'location' => "{$relative}:{$class->getStartLine()}",
            ];
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $depends = [];
        $locations = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            $depends[$fact['domain']] = $fact['depends'];

            $locations[$fact['domain']] = $fact['location'];
        }

        $faults = [];

        foreach (array_keys($depends) as $domain) {
            foreach (self::cyclesFrom($domain, $depends) as $cycle) {
                $names = implode(' -> ', array_map(self::shortNameOf(...), $cycle));

                $faults[] = "{$locations[$cycle[0]]}\tDomains depend on each other: {$names}";
            }
        }

        $unique = array_values(array_unique($faults));

        sort($unique);

        return $unique;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Domains depend on each other: move what one does with the other into the domain that owns the subject, so '
            .'the dependency runs one way.';
    }

    /**
     * The cycles that start at the domain and come back to it, each starting at its first domain by name.
     *
     * @param  string  $start
     * @param  array<string, list<string>>  $depends
     * @return list<list<string>>
     */
    private static function cyclesFrom(string $start, array $depends): array
    {
        $cycles = [];

        $paths = [[$start]];

        while ($paths !== []) {
            $path = array_pop($paths);
            $last = $path[count($path) - 1];

            foreach ($depends[$last] ?? [] as $next) {
                if ($next === $start) {
                    $cycles[] = self::fromFirst([...$path, $start]);
                } elseif (! in_array($next, $path, true)) {
                    $paths[] = [...$path, $next];
                }
            }
        }

        return $cycles;
    }

    /**
     * The cycle turned to start, and end, at its first domain by name.
     *
     * @param  list<string>  $cycle
     * @return list<string>
     */
    private static function fromFirst(array $cycle): array
    {
        $domains = array_slice($cycle, 0, -1);

        if ($domains === []) {
            return $cycle;
        }

        $first = array_search(min($domains), $domains, true);

        $turned = [...array_slice($domains, (int) $first), ...array_slice($domains, 0, (int) $first)];

        return [...$turned, $turned[0]];
    }

    /**
     * The full name of the domain class the reference names.
     */
    private static function classOf(ClassConstFetch $fetch): string
    {
        return DomainDependencyReader::classNamedBy($fetch);
    }

    /**
     * The domain's name, its class name without Domain.
     */
    private static function shortNameOf(string $className): string
    {
        return substr(class_basename($className), 0, -strlen('Domain'));
    }

    // ----------[ Tests ]----------

    /**
     * Domains that lead back to each other are found, and a chain that ends is not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'two domains of one extension that need each other are found',
                        ['tests/Fixtures/ExtensionCycles'],
                        [
                            "tests/Fixtures/ExtensionCycles/PortsDomain.php:10\tDomains depend on each other: Ports -> Ships -> Ports",
                        ],
                    ),
                    new FixtureCase(
                        'two domains that name each other, one of them as optional, are found, and a chain that ends is not',
                        ['tests/Fixtures/DomainCycles'],
                        [
                            "tests/Fixtures/DomainCycles/Domains.php:10\tDomains depend on each other: Ferries -> Harbours -> Ferries",
                        ],
                    ),
                ];
            }
        };
    }
}
