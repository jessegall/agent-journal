<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain's store is for access from outside the domain only, and only the domain queries its own models: a store
 * that uses a class of another domain, a class that uses its own domain's store, and a static call on another
 * domain's model. Each fault is "line<TAB>fault".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class DomainBoundaryValidator extends ArchitectureValidator
{
    /**
     * The domain a namespace belongs to, as its first group: Domain\<Name>\..., also inside a fixture's namespace.
     */
    private const string DOMAIN_NAMESPACE = '/(?:^|\\\\)Domain\\\\(?:Core\\\\)?([A-Z][A-Za-z]*)(?:\\\\|$)/';

    /**
     * A store: a class named <Something>Store right under its domain's namespace.
     */
    private const string STORE_NAME = '/(?:^|\\\\)Domain\\\\(?:Core\\\\)?[A-Z][A-Za-z]*\\\\[A-Z][A-Za-z]*Store$/';

    /**
     * A model: a class in a domain's Models namespace.
     */
    private const string MODEL_NAME = '/(?:^|\\\\)Domain\\\\(?:Core\\\\)?[A-Z][A-Za-z]*\\\\Models\\\\/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'domain-boundary:1';
    }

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

    public function message(): string
    {
        return 'A store is for access from outside its domain only, and only the domain queries its own models: a store '
            .'uses nothing of another domain, a domain never uses its own store, and code of another domain asks the '
            .'store instead of querying the model.';
    }

    /**
     * The faults of one class of the domain.
     *
     * @return list<string>
     */
    private static function faultsOf(Class_ $class, string $domain): array
    {
        $className = $class->namespacedName?->toString() ?? '';
        $shortName = $class->name?->toString() ?? '';
        $isStore = self::regexMatch(self::STORE_NAME, $className) === 1;
        $faults = [];

        foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
            $usedName = self::fullNameOf($name);
            $usedDomain = self::domainOf($usedName);
            $line = $name->getStartLine();

            if ($isStore && $usedDomain !== '' && $usedDomain !== $domain) {
                $faults[] = "{$line}\t{$shortName} uses {$usedName} of the {$usedDomain} domain";
            }

            $isDomainStore = $usedDomain === $domain && self::regexMatch(self::STORE_NAME, $usedName) === 1;

            if (! $isStore && $isDomainStore) {
                $faults[] = "{$line}\t{$shortName} uses its own domain's store {$usedName}";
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
     * The fault of a static call on another domain's model, empty for any other call.
     */
    private static function queryFaultOf(StaticCall $call, string $domain, string $shortName): string
    {
        if (! $call->class instanceof Name || ! $call->name instanceof Identifier) {
            return '';
        }

        $model = self::fullNameOf($call->class);
        $modelDomain = self::domainOf($model);
        $isForeignModel = $modelDomain !== $domain && self::regexMatch(self::MODEL_NAME, $model) === 1;

        if (! $isForeignModel) {
            return '';
        }

        return "{$call->getStartLine()}\t{$shortName} queries {$model}::{$call->name->toString()} of the {$modelDomain} domain";
    }

    /**
     * The domain a full class name or namespace belongs to, empty outside every domain.
     */
    private static function domainOf(string $name): string
    {
        return self::regexMatch(self::DOMAIN_NAMESPACE, $name, $matches) === 1 ? $matches[1] : '';
    }

    /**
     * The full name a name in the code stands for.
     */
    private static function fullNameOf(Node $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        return $resolved instanceof Name ? $resolved->toString() : '';
    }

    // ----------[ Tests ]----------

    /**
     * A store stays inside its domain, the domain never uses its own store, and no domain queries another's models.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a store using another domain, a domain using its own store, and a query of another domain\'s model are found',
                        ['tests/Fixtures/DomainBoundaries'],
                        [
                            "17\tReaderPage queries Tests\\Fixtures\\DomainBoundaries\\Domain\\Shelves\\Models\\Shelf::query of the Shelves domain",
                            "18\tShelfPage uses its own domain's store Tests\\Fixtures\\DomainBoundaries\\Domain\\Shelves\\ShelvesStore",
                            "16\tShelvesStore uses Tests\\Fixtures\\DomainBoundaries\\Domain\\Readers\\ReadersStore of the Readers domain",
                        ],
                    ),
                ];
            }
        };
    }
}
