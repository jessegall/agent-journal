<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\DomainApi;
use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every domain has exactly one API, the class named after it that its domain class declares. Facts are each domain class
 * with the API it declares and each class that is an API.
 *
 * @extends CodeValidator<array{type: string, namespace: string, name: string, api: string, declaresApi: bool, hasOperation: bool}>
 */
final readonly class DomainApiValidator extends CodeValidator
{
    /**
     * The domain.
     */
    private const string DOMAIN = 'domain';

    /**
     * The api.
     */
    private const string API = 'api';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'domain-api:3';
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
                'api' => self::declaredApiOf($class),
                'declaresApi' => $class->getMethod('api') !== null,
                'hasOperation' => self::hasOperation($class),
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
        $faults = [];

        foreach ($domains as $domain) {
            $wanted = substr($domain['name'], 0, -strlen('Domain')).'Api';
            $besideIt = array_filter($apis, static fn (array $api): bool => $api['namespace'] === $domain['namespace']);
            $names = array_column($besideIt, 'name');

            if (! $domain['declaresApi'] && $names === []) {
                continue;
            }

            if ($domain['api'] !== "{$domain['namespace']}\\{$wanted}") {
                $faults[] = "{$domain['name']} does not declare {$wanted} as its API";
            }

            if ($names !== [$wanted]) {
                $found = $names === [] ? 'none' : implode(', ', $names);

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
            .'DomainApi, beside the domain class, which names it in api(). A domain nobody asks anything of has none.';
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
     * The full name of the class the domain's api() gives back; empty when it declares none.
     */
    private static function declaredApiOf(Class_ $class): string
    {
        $return = NodeIndex::findFirstInstanceOf($class->getMethod('api')->stmts ?? [], Return_::class);
        $value = $return?->expr;

        if ($value instanceof ClassConstFetch && $value->class instanceof Name) {
            return $value->class->toString();
        }

        return '';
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
     * A domain with a second API and one with an empty API are found.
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
                        'a domain with a second API or an empty one is found; one without any is not',
                        ['tests/Fixtures/DomainApis'],
                        [
                            'RoomsDomain must have RoomsApi as its one API, and has RoomsApi, RoomsSecondApi',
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
