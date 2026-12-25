<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\DomainApi;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every domain has exactly one API, the class named after it beside its domain class and bound to its contract, which
 * has a request make it once. Facts are each domain class, each class that is an API and each contract with the class
 * it binds.
 *
 * @extends CodeValidator<array{type: string, namespace: string, name: string, hasOperation: bool, isShared: bool}>
 */
final readonly class DomainApiValidator extends CodeValidator
{
    private const string DOMAIN = 'domain';

    private const string API = 'api';

    /**
     * The class a contract binds.
     */
    private const string BOUND = 'bound';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'domain-api:5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $fullName = $class->namespacedName?->toString() ?? '';
            $separator = (int) strrpos($fullName, '\\');

            $fact = [
                'namespace' => substr($fullName, 0, $separator),
                'name' => ltrim(substr($fullName, $separator), '\\'),
                'hasOperation' => self::hasOperation($class),
                'isShared' => false,
            ];

            if (self::isA($class, Domain::class)) {
                $facts[] = [
                    'type' => self::DOMAIN,
                    ...$fact,
                ];
            }

            if (self::isA($class, DomainApi::class)) {
                $facts[] = [
                    'type' => self::API,
                    ...$fact,
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Interface_::class) as $contract) {
            foreach (self::classesBoundBy($contract) as $class) {
                $facts[] = [
                    'type' => self::BOUND,
                    'namespace' => '',
                    'name' => $class,
                    'hasOperation' => false,
                    'isShared' => self::isShared($contract),
                ];
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge(...array_values($facts));
        $domains = array_filter($all, static fn (array $fact): bool => $fact['type'] === self::DOMAIN);
        $apis = array_filter($all, static fn (array $fact): bool => $fact['type'] === self::API);
        $contracts = array_filter($all, static fn (array $fact): bool => $fact['type'] === self::BOUND);
        $shared = array_column($contracts, 'isShared', 'name');
        $faults = [];

        foreach ($domains as $domain) {
            $wanted = substr($domain['name'], 0, -strlen('Domain')).'Api';
            $besideIt = array_filter($apis, static fn (array $api): bool => $api['namespace'] === $domain['namespace']);
            $names = array_column($besideIt, 'name');

            if ($names === []) {
                continue;
            }

            $isShared = $shared["{$domain['namespace']}\\{$wanted}"] ?? null;

            if ($isShared === null) {
                $faults[] = "{$wanted} is bound to no contract";
            }

            if ($isShared === false) {
                $faults[] = "{$wanted} is made anew for each class that uses it";
            }

            if ($names !== [$wanted]) {
                $found = implode(', ', $names);

                $faults[] = "{$domain['name']} must have {$wanted} as its one API, and has {$found}";
            }

            foreach ($besideIt as $api) {
                if (! $api['hasOperation']) {
                    $faults[] = "{$api['name']} offers no operation";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A domain others ask something of has exactly one API: a class named after the domain that implements '
            .'DomainApi, beside the domain class, bound to its contract with #[Scoped] and #[Bind(...)]. A domain '
            .'nobody asks anything of has none.';
    }

    /**
     * Whether the class implements the contract itself or through another one, such as an API through its own contract.
     *
     * @param  Class_  $class
     * @param  class-string  $contract
     * @return bool
     */
    private static function isA(Class_ $class, string $contract): bool
    {
        return array_any(
            $class->implements,
            static fn (Name $interface): bool => $interface->toString() === $contract
                || ParsedFile::extendsType($interface->toString(), $contract),
        );
    }

    /**
     * The full name of each class the contract's Bind names.
     *
     * @param  Interface_  $contract
     * @return list<string>
     */
    private static function classesBoundBy(Interface_ $contract): array
    {
        $classes = [];

        foreach (NodeIndex::findInstanceOf($contract->attrGroups, Attribute::class) as $attribute) {
            $value = $attribute->args[0]->value ?? null;

            if (
                $attribute->name->toString() === Bind::class
                && $value instanceof ClassConstFetch
                && $value->class instanceof Name
            ) {
                $classes[] = $value->class->toString();
            }
        }

        return $classes;
    }

    /**
     * Whether a request makes what the contract binds once.
     */
    private static function isShared(Interface_ $contract): bool
    {
        return array_any(
            NodeIndex::findInstanceOf($contract->attrGroups, Attribute::class),
            static fn (Attribute $attribute): bool => $attribute->name->toString() === Scoped::class,
        );
    }

    /**
     * Whether the class offers something to call, itself or through a trait or a parent.
     */
    private static function hasOperation(Class_ $class): bool
    {
        $isInherited = $class->getTraitUses() !== [] || $class->extends !== null;

        return $isInherited || array_any(
            $class->getMethods(),
            static fn (ClassMethod $method): bool => $method->isPublic() && ! $method->isMagic(),
        );
    }

    // ----------[ Tests ]----------

    /**
     * A domain with a second API, one with an empty API and one whose API is made more than once are found.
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
                        'a domain with a second API, an empty one, one not shared or one without a contract is found',
                        ['tests/Fixtures/DomainApis'],
                        [
                            'RoomsApi is made anew for each class that uses it',
                            'RoomsDomain must have RoomsApi as its one API, and has RoomsApi, RoomsSecondApi',
                            'ShelvesApi is bound to no contract',
                            'ShelvesApi offers no operation',
                        ],
                    ),
                    new FixtureCase(
                        'an API that implements DomainApi through its own contract counts as the API of its domain',
                        ['tests/Fixtures/DomainApiContracts'],
                        [],
                    ),
                ];
            }
        };
    }
}
