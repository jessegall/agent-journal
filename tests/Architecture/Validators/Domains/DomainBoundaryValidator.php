<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainClass;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain's store is for access from outside the domain only, and only the domain queries its own models: a store
 * that uses a class of another domain, a class that uses its own domain's API, and a static call on another
 * domain's model. Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class DomainBoundaryValidator extends CodeValidator
{
    /**
     * An API: a class named <Something>Api right under its domain's namespace, or the contract it is asked by.
     */
    private const string API_REST = '/^(?:Contracts\\\\)?[A-Z][A-Za-z]*Api$/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'domain-boundary:6';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Namespace_::class) as $namespace) {
            $domain = self::domainOf($namespace->name?->toString() ?? '');

            if ($domain === '') {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($namespace->stmts, Class_::class) as $class) {
                array_push($faults, ...self::faultsOf($class, $domain));
            }
        }

        return array_values(array_unique($faults));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'The API of a domain is for access from outside it only, and only the domain queries its own models: an '
            .'API uses nothing of another domain but a value it gives back or a contract it hands on, a domain uses its own API only to declare it, and code of another domain '
            .'asks the API instead of querying the model.';
    }

    /**
     * The faults of one class of the domain.
     *
     * @param  Class_  $class
     * @param  string  $domain
     * @return list<string>
     */
    private static function faultsOf(Class_ $class, string $domain): array
    {
        $className = $class->namespacedName?->toString() ?? '';
        $shortName = $class->name?->toString() ?? '';
        $isApi = self::isApi($className);
        $passedOn = array_merge([], ...array_map(self::passedOnBy(...), $class->getMethods()));
        $faults = [];

        foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
            $usedName = self::fullNameOf($name);
            $usedDomain = self::domainOf($usedName);
            $line = $name->getStartLine();

            if ($isApi && $usedDomain !== '' && $usedDomain !== $domain && ! in_array($name, $passedOn, true)) {
                $faults[] = "{$line}\t{$shortName} uses {$usedName} of the {$usedDomain} domain";
            }

            $isDomainApi = $usedDomain === $domain && self::isApi($usedName);

            if (! $isApi && $isDomainApi && $shortName !== "{$domain}Domain") {
                $faults[] = "{$line}\t{$shortName} uses its own domain's API {$usedName}";
            }
        }

        foreach (NodeIndex::findInstanceOf($class, StaticCall::class) as $call) {
            $fault = self::queryFaultOf($call, $domain, $shortName);

            if ($fault !== '') {
                $faults[] = $fault;
            }
        }

        return $faults;
    }

    /**
     * The types in the method's signature that an API may name of a domain below it: the value it gives back, and a
     * contract it is handed and passes on.
     *
     * @param  ClassMethod  $method
     * @return list<Name>
     */
    private static function passedOnBy(ClassMethod $method): array
    {
        $passedOn = $method->returnType instanceof Name ? [$method->returnType] : [];

        foreach ($method->params as $parameter) {
            $types = $parameter->type instanceof UnionType ? $parameter->type->types : [$parameter->type];

            foreach ($types as $type) {
                if ($type instanceof Name && str_contains(self::fullNameOf($type), '\\Contracts\\')) {
                    $passedOn[] = $type;
                }
            }
        }

        return $passedOn;
    }

    /**
     * The fault of a static call on another domain's model, empty for any other call.
     */
    private static function queryFaultOf(StaticCall $call, string $domain, string $shortName): string
    {
        if (! $call->class instanceof Name || ! $call->name instanceof Identifier) {
            return '';
        }

        $model = self::fullNameOf($call->class);
        $modelDomain = self::domainOf($model);
        $isForeignModel = $modelDomain !== $domain && self::isModel($model);

        if (! $isForeignModel) {
            return '';
        }

        return "{$call->getStartLine()}\t{$shortName} queries {$model}::{$call->name->toString()} of the {$modelDomain} domain";
    }

    /**
     * Whether the class is the Api of a domain, or its contract.
     */
    private static function isApi(string $class): bool
    {
        return DomainClass::of($class)->filter(static fn (DomainClass $found): bool => self::regexMatch(
            self::API_REST,
            $found->rest,
        ) === 1)->isDefined();
    }

    /**
     * Whether the class is a model of a domain.
     */
    private static function isModel(string $class): bool
    {
        return DomainClass::of($class)
            ->filter(static fn (DomainClass $found): bool => str_starts_with($found->rest, 'Models\\'))
            ->isDefined();
    }

    /**
     * The domain a full class name or namespace belongs to, empty outside every domain.
     */
    private static function domainOf(string $name): string
    {
        return DomainClass::nameIn($name);
    }

    /**
     * The full name a name in the code stands for.
     */
    private static function fullNameOf(Node $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A store stays inside its domain, the domain never uses its own store, and no domain queries another's models.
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
                        'a store using another domain, a domain using its own store, and a query of another domain\'s model are found',
                        ['tests/Fixtures/DomainBoundaries'],
                        [
                            "17\tReaderPage queries Tests\\Fixtures\\DomainBoundaries\\Domain\\Shelves\\Models\\Shelf::query of the Shelves domain",
                            "14\tShelfMenu uses its own domain's API Tests\\Fixtures\\DomainBoundaries\\Domain\\Shelves\\Contracts\\ShelvesApi",
                            "18\tShelfPage uses its own domain's API Tests\\Fixtures\\DomainBoundaries\\Domain\\Shelves\\ShelvesApi",
                            "16\tShelvesApi uses Tests\\Fixtures\\DomainBoundaries\\Domain\\Readers\\ReadersApi of the Readers domain",
                        ],
                    ),
                ];
            }
        };
    }
}
