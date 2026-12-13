<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain uses only core and the domains its dependencies() require, directly or through a domain it requires. A class marked for
 * an optional domain uses that one and all it requires too, but never its API. Each fault is "path:line<TAB>Domain uses Other
 * without requiring it".
 *
 * @phpstan-type Fact array{
 *     type: 'requires'|'optional'|'uses',
 *     domain: string,
 *     named: list<string>,
 *     marks: list<string>,
 *     isApi: bool,
 *     location: string,
 * }
 *
 * @extends CodeValidator<Fact>
 */
final readonly class DomainRequirementValidator extends CodeValidator
{
    /**
     * The domain a class belongs to, as its first group: Domain\<Name> or Domain\Core\<Name>, also inside a fixture's
     * namespace.
     */
    private const string DOMAIN_NAMESPACE = '/(?:^|\\\\)Domain\\\\(?:Core\\\\)?([A-Z][A-Za-z]*)(?:\\\\|$)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'domain-requirement:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $domain = self::domainOf($class->namespacedName?->toString() ?? '');

            if ($domain === '') {
                continue;
            }

            $isDomain = DomainDependencyReader::isDomain($class);

            if ($isDomain) {
                $facts[] = self::fact('requires', $domain, self::domainsNamedBy(DomainDependencyReader::requiredOf($class)));
                $facts[] = self::fact('optional', $domain, self::domainsNamedBy(DomainDependencyReader::optionalOf($class)));
            }

            $marks = $isDomain
                ? self::domainsNamedBy(DomainDependencyReader::optionalOf($class))
                : array_map(self::domainOf(...), DomainDependencyReader::marksOf($class));

            foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
                $used = DomainDependencyReader::fullNameOf($name);
                $usedDomain = self::domainOf($used);

                if ($usedDomain !== '' && $usedDomain !== $domain) {
                    $facts[] = self::fact('uses', $domain, [$usedDomain], $marks, str_ends_with($used, 'Api'), "{$relative}:{$name->getStartLine()}");
                }
            }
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
        $named = [
            'requires' => [],
            'optional' => [],
        ];

        $uses = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact['type'] === 'uses') {
                $uses[] = $fact;
            } else {
                $named[$fact['type']][$fact['domain']] = $fact['named'];
            }
        }

        $faults = [];

        foreach ($uses as $use) {
            $optional = array_intersect($use['marks'], $named['optional'][$use['domain']] ?? []);
            $required = self::reachableFrom($named['requires'][$use['domain']] ?? [], $named['requires']);
            $extra = self::reachableFrom(array_values($optional), $named['requires']);
            $used = $use['named'][0] ?? '';

            if (in_array($used, $required, true)) {
                continue;
            }

            if (! in_array($used, $extra, true)) {
                $faults[] = "{$use['location']}\t{$use['domain']} uses {$used} without requiring it";
            } elseif ($use['isApi'] && in_array($used, $optional, true)) {
                $faults[] = "{$use['location']}\t{$use['domain']} uses the API of {$used}, which is optional";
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
        return 'A domain uses only core and the domains it requires: name the domain in dependencies() where the use is '
            .'right, or reach it through the store of a domain it requires.';
    }

    /**
     * @param  'requires'|'optional'|'uses'  $type
     * @param  list<string>  $named
     * @param  list<string>  $marks
     * @return Fact
     */
    private static function fact(
        string $type,
        string $domain,
        array $named,
        array $marks = [],
        bool $isApi = false,
        string $location = '',
    ): array {
        return [
            'type' => $type,
            'domain' => $domain,
            'named' => $named,
            'marks' => $marks,
            'isApi' => $isApi,
            'location' => $location,
        ];
    }

    /**
     * These domains and every domain they require, directly or through the domains they require.
     *
     * @param  list<string>  $domains
     * @param  array<string, list<string>>  $requires
     * @return list<string>
     */
    private static function reachableFrom(array $domains, array $requires): array
    {
        $reached = [];
        $waiting = $domains;

        while ($waiting !== []) {
            $next = array_shift($waiting);

            if (! in_array($next, $reached, true)) {
                $reached[] = $next;

                array_push($waiting, ...($requires[$next] ?? []));
            }
        }

        return $reached;
    }

    /**
     * @param  list<ClassConstFetch>  $fetches
     * @return list<string>
     */
    private static function domainsNamedBy(array $fetches): array
    {
        $domains = array_map(
            static fn (ClassConstFetch $fetch): string => self::domainOf(DomainDependencyReader::classNamedBy($fetch)),
            $fetches,
        );

        return array_values(array_filter($domains));
    }

    /**
     * The domain of a full class name, empty outside every domain.
     */
    private static function domainOf(string $class): string
    {
        if (self::regexMatch(self::DOMAIN_NAMESPACE, $class, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A domain using a domain it does not require is found, and one it requires through another is not.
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
                        'a use of a domain that is not required is found, and one required through another domain is not',
                        [
                            'tests/Fixtures/DomainRequirements',
                        ],
                        [
                            "tests/Fixtures/DomainRequirements/Domains.php:26\tZebras uses Stables without requiring it",
                        ],
                    ),
                    new FixtureCase(
                        'a class marked for an optional domain uses it, an unmarked one does not, and none uses its API',
                        [
                            'tests/Fixtures/OptionalRequirements',
                        ],
                        [
                            "tests/Fixtures/OptionalRequirements/Domains.php:26\tZebras uses Stables without requiring it",
                            "tests/Fixtures/OptionalRequirements/Domains.php:41\tZebras uses the API of Stables, which is optional",
                        ],
                    ),
                ];
            }
        };
    }
}
