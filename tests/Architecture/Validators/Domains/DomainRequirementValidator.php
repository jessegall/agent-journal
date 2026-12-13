<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain uses only core and the domains its requires() names, directly or through a domain it requires. Each fault
 * is "path:line<TAB>Domain uses Other without requiring it".
 *
 * @phpstan-type Fact array{0: 'requires', 1: string, 2: list<string>}|array{0: 'uses', 1: string, 2: string, 3: string}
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

    #[Override]
    public function key(): string
    {
        return 'domain-requirement:1';
    }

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

            if ($class instanceof Class_ && $class->getMethod('requires') !== null && str_ends_with($class->name?->toString() ?? '', 'Domain')) {
                $facts[] = ['requires', $domain, self::requiredDomainsOf($class)];
            }

            foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
                $used = self::domainOf(self::fullNameOf($name));

                if ($used !== '' && $used !== $domain) {
                    $facts[] = ['uses', $domain, $used, "{$relative}:{$name->getStartLine()}"];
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
        $requires = [];
        $uses = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact[0] === 'requires') {
                $requires[$fact[1]] = $fact[2];
            } else {
                $uses[] = $fact;
            }
        }

        $faults = [];

        foreach ($uses as [, $domain, $used, $location]) {
            if (! in_array($used, self::reachableFrom($domain, $requires), true)) {
                $faults[] = "{$location}\t{$domain} uses {$used} without requiring it";
            }
        }

        $unique = array_values(array_unique($faults));

        sort($unique);

        return $unique;
    }

    #[Override]
    public function message(): string
    {
        return 'A domain uses only core and the domains it requires: add the domain to requires() where the use is '
            .'right, or reach it through the store of a domain it requires.';
    }

    /**
     * Every domain the domain requires, directly or through the domains it requires.
     *
     * @param  array<string, list<string>>  $requires
     * @return list<string>
     */
    private static function reachableFrom(string $domain, array $requires): array
    {
        $reached = [];
        $waiting = $requires[$domain] ?? [];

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
     * The names of the domains the domain class's requires() lists.
     *
     * @return list<string>
     */
    private static function requiredDomainsOf(Class_ $class): array
    {
        $method = $class->getMethod('requires');
        $required = [];

        foreach (NodeIndex::findInstanceOf($method ?? [], ClassConstFetch::class) as $fetch) {
            $name = $fetch->class instanceof Name ? self::domainOf(self::fullNameOf($fetch->class)) : '';

            if ($name !== '') {
                $required[] = $name;
            }
        }

        return $required;
    }

    /**
     * The domain of a full class name, empty outside every domain.
     */
    private static function domainOf(string $class): string
    {
        return self::regexMatch(self::DOMAIN_NAMESPACE, $class, $matches) === 1 ? $matches[1] : '';
    }

    /**
     * The full name a name in the code stands for.
     */
    private static function fullNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        return $resolved instanceof Name ? $resolved->toString() : $name->toString();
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
                        ['tests/Fixtures/DomainRequirements'],
                        ["tests/Fixtures/DomainRequirements/Domains.php:23\tZebras uses Stables without requiring it"],
                    ),
                ];
            }
        };
    }
}
