<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain uses only core and the domains it requires, and holds no id of a record of a domain it does not require
 * in a property or a column, also when that domain is optional; a class marked for an optional domain may use it. Each fault is "path:line<TAB>Domain uses Other without
 * requiring it" or "path:line<TAB>Domain holds an id of Other's Model".
 *
 * @phpstan-type Fact array{
 *     type: 'requires'|'optional'|'uses'|'model'|'holds'|'contract-id',
 *     domain: string,
 *     named: list<string>,
 *     marks: list<string>,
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

    /**
     * The domain a file belongs to by its folder, as its first group: domain/<Name> or domain/Core/<Name>.
     */
    private const string DOMAIN_FOLDER = '#(?:^|/)domain/(?:Core/)?([A-Z][A-Za-z]*)/#';

    /**
     * The name of an id property, with the record before Id or Ids as its first group.
     */
    private const string ID_PROPERTY = '/^([a-z][A-Za-z]*?)Ids?$/';

    /**
     * The name of an id column, with the record before _id or _ids as its first group.
     */
    private const string ID_COLUMN = '/^([a-z][a-z_]*?)_ids?$/';

    /**
     * Who holds the ids in the engine's own code, which may hold the id of no domain's record.
     */
    private const string ENGINE = 'Engine';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'domain-requirement:6';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = self::columnFactsOf($file, $relative);

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $className = $class->namespacedName?->toString() ?? '';
            $domain = self::domainOf($className);

            if ($domain === '') {
                array_push($facts, ...self::engineFactsOf($class, $className, $relative));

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

            $attributeNames = array_map(
                static fn (Attribute $attribute): Name => $attribute->name,
                array_merge([], ...array_column($class->attrGroups, 'attrs')),
            );

            foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
                $used = DomainDependencyReader::fullNameOf($name);
                $usedDomain = self::domainOf($used);

                if ($usedDomain !== '' && $usedDomain !== $domain) {
                    // PHP loads the class of an attribute only when somebody reads it, so it may be of an optional domain.
                    $usedMarks = in_array($name, $attributeNames, true) ? [...$marks, $usedDomain] : $marks;

                    $facts[] = self::fact('uses', $domain, [$usedDomain], $usedMarks, "{$relative}:{$name->getStartLine()}");
                }
            }

            if ($className !== '' && ParsedFile::isLoadable($className) && ParsedFile::matchesType($className, Model::class)) {
                $core = str_contains($className, 'Domain\\Core\\') ? ['core'] : [];

                $facts[] = self::fact('model', $domain, [$class->name?->toString() ?? ''], $core);
            }

            array_push($facts, ...self::propertyFactsOf($class, $domain, $marks, $relative));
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
        $holds = [];
        $models = [];
        $coreModels = [];
        $contractIds = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            match ($fact['type']) {
                'uses' => $uses[] = $fact,
                'holds' => $holds[] = $fact,
                'model' => [$models[$fact['named'][0]], $coreModels[$fact['named'][0]]] = [
                    $fact['domain'],
                    $fact['marks'] !== [],
                ],
                'contract-id' => $contractIds[$fact['named'][0]] = true,
                default => $named[$fact['type']][$fact['domain']] = $fact['named'],
            };
        }

        $faults = [];

        foreach ($uses as $use) {
            $optional = array_intersect($use['marks'], $named['optional'][$use['domain']] ?? []);
            $used = $use['named'][0] ?? '';

            $usableDomains = [...$named['requires'][$use['domain']] ?? [], ...$optional];

            if (! in_array($used, $usableDomains, true)) {
                $faults[] = "{$use['location']}\t{$use['domain']} uses {$used} without requiring it";
            }
        }

        foreach ($holds as $hold) {
            $model = self::modelHeldBy($hold['named'][0] ?? '', $models);
            $owner = $models[$model] ?? $hold['domain'];
            $usableDomains = $named['requires'][$hold['domain']] ?? [];
            $isCore = ($coreModels[$model] ?? false) || isset($contractIds[$model]);

            if (! $isCore && $owner !== $hold['domain'] && ! in_array($owner, $usableDomains, true)) {
                $faults[] = "{$hold['location']}\t{$hold['domain']} holds an id of {$owner}'s {$model}";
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
        return 'A domain uses only core and the domains it names itself: name the domain in dependencies() where the use is '
            .'right, also when another domain it requires requires it.';
    }

    /**
     * @param  'requires'|'optional'|'uses'|'model'|'holds'|'contract-id'  $type
     * @param  string  $domain
     * @param  list<string>  $named
     * @param  list<string>  $marks
     * @param  string  $location
     * @return Fact
     */
    private static function fact(
        string $type,
        string $domain,
        array $named,
        array $marks = [],
        string $location = '',
    ): array {
        return [
            'type' => $type,
            'domain' => $domain,
            'named' => $named,
            'marks' => $marks,
            'location' => $location,
        ];
    }

    /**
     * The facts of the id columns a migration declares, held by the domain whose folder it is in, or by the engine.
     *
     * @param  ParsedFile  $file
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function columnFactsOf(ParsedFile $file, string $relative): array
    {
        if (! str_contains($relative, 'database/migrations/')) {
            return [];
        }

        $holder = self::regexMatch(self::DOMAIN_FOLDER, $relative, $matches) === 1 ? $matches[1] : self::ENGINE;
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $column = self::columnOf($call);

            if ($column !== '' && self::regexMatch(self::ID_COLUMN, $column, $found) === 1) {
                $facts[] = self::fact('holds', $holder, [Str::studly($found[1])], [], "{$relative}:{$call->getStartLine()}");
            }
        }

        return $facts;
    }

    /**
     * The column a call on $table declares by its first argument, empty for any other call.
     */
    private static function columnOf(MethodCall $call): string
    {
        $isTable = $call->var instanceof Variable && $call->var->name === 'table';
        $first = $call->args[0] ?? null;

        if ($isTable && $first instanceof Arg && $first->value instanceof String_) {
            return $first->value->value;
        }

        return '';
    }

    /**
     * The facts of an app class: the ids its contract declares, which a domain that fills it in may hold, or else the
     * id properties it declares.
     *
     * @param  ClassLike  $class
     * @param  string  $className
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function engineFactsOf(ClassLike $class, string $className, string $relative): array
    {
        if (! str_starts_with($className, 'App\\')) {
            return [];
        }

        if ($class instanceof Interface_) {
            return self::contractIdFactsOf($class);
        }

        return self::propertyFactsOf($class, self::ENGINE, [], $relative);
    }

    /**
     * The model of each id a contract's methods take, such as Project for $projectId.
     *
     * @param  Interface_  $contract
     * @return list<Fact>
     */
    private static function contractIdFactsOf(Interface_ $contract): array
    {
        $facts = [];

        foreach ($contract->getMethods() as $method) {
            foreach ($method->params as $parameter) {
                $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

                if (str_ends_with($name, 'Id') && $name !== 'actorId') {
                    $facts[] = self::fact('contract-id', self::ENGINE, [ucfirst(substr($name, 0, -2))]);
                }
            }
        }

        return $facts;
    }

    /**
     * The facts of the id properties a class declares: its properties and its promoted constructor values.
     *
     * @param  ClassLike  $class
     * @param  string  $holder
     * @param  list<string>  $marks
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function propertyFactsOf(ClassLike $class, string $holder, array $marks, string $relative): array
    {
        $facts = [];

        foreach (self::propertyNamesOf($class) as $line => $names) {
            foreach ($names as $name) {
                if (self::regexMatch(self::ID_PROPERTY, $name, $found) === 1) {
                    $facts[] = self::fact('holds', $holder, [ucfirst($found[1])], $marks, "{$relative}:{$line}");
                }
            }
        }

        return $facts;
    }

    /**
     * The names of a class's properties and promoted constructor values, by their line.
     *
     * @param  ClassLike  $class
     * @return array<int, list<string>>
     */
    private static function propertyNamesOf(ClassLike $class): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($class, Property::class) as $property) {
            foreach ($property->props as $item) {
                $names[$property->getStartLine()][] = $item->name->toString();
            }
        }

        foreach (NodeIndex::findInstanceOf($class, Param::class) as $parameter) {
            if ($parameter->flags !== 0 && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $names[$parameter->getStartLine()][] = $parameter->var->name;
            }
        }

        return $names;
    }

    /**
     * The model whose id the record name holds: the longest model name it ends with, empty when it names no model.
     *
     * @param  string  $record
     * @param  array<string, string>  $models
     * @return string
     */
    private static function modelHeldBy(string $record, array $models): string
    {
        $held = '';

        foreach (array_keys($models) as $model) {
            if (str_ends_with($record, $model) && strlen($model) > strlen($held)) {
                $held = $model;
            }
        }

        return $held;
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
     * A domain using a domain it does not name itself is found, also one that another domain it requires requires.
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
                        'a use of a domain that is not required is found, also when it is required through another domain',
                        ['tests/Fixtures/DomainRequirements'],
                        [
                            "tests/Fixtures/DomainRequirements/Domains.php:25\tZebras uses Fields without requiring it",
                            "tests/Fixtures/DomainRequirements/Domains.php:26\tZebras uses Stables without requiring it",
                        ],
                    ),
                    new FixtureCase(
                        'an id of a record of a domain that is not required is found, in a property or a column, also beside an engine part of its name; one of its own, of a required domain or named by a contract of the journal is not',
                        ['tests/Fixtures/DomainRecordIds'],
                        [
                            "tests/Fixtures/DomainRecordIds/Domain/Zebras/MoveZebraCommand.php:12\tZebras holds an id of Stables's Stable",
                            "tests/Fixtures/DomainRecordIds/Domain/Zebras/MoveZebraCommand.php:13\tZebras holds an id of Barns's Barn",
                            "tests/Fixtures/DomainRecordIds/migrations/domain/Zebras/database/migrations/2026_01_01_000000_create_zebras_table.php:16\tZebras holds an id of Stables's Stable",
                        ],
                    ),
                    new FixtureCase(
                        'a class marked for an optional domain uses it and its API, and an unmarked one uses neither',
                        ['tests/Fixtures/OptionalRequirements'],
                        [
                            "tests/Fixtures/OptionalRequirements/Domains.php:26\tZebras uses Stables without requiring it",
                        ],
                    ),
                ];
            }
        };
    }
}
