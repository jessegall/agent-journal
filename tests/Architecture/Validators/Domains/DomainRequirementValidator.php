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
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainClass;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Architecture\Support\NameWordSplitter;
use Tests\Architecture\Support\OwnedNameReader;
use Tests\Support\NeededDomainReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain knows only core and the domains it requires; the engine knows no domain. Of another domain it uses no
 * class, names no route, text, setting or table, holds no id of a record, and declares no contract about a record that
 * only that domain fills in. A class marked for an optional domain may do so, a column never. A word by itself, such as
 * task or chat, is no fault. Each fault is "path:line<TAB>what is known of which domain".
 *
 * @phpstan-type FactType 'requires'|'optional'|'uses'|'model'|'holds'|'contract-id'|'route'|'key'|'contract'|'fills'
 * @phpstan-type Fact array{
 *     type: FactType,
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
     * The domain a file belongs to by its folder, as its first group: domain/<Name> or domain/Core/<Name>.
     */
    private const string DOMAIN_FOLDER = '#(?:^|/)domain/(?:Core/)?([A-Z][A-Za-z]*)/#';

    /**
     * The name of an id column, with the record before _id or _ids as its first group.
     */
    private const string ID_COLUMN = '/^([a-z][a-z_]*?)_ids?$/';

    /**
     * A name that holds an id, with the record before Id or Ids as its first group.
     */
    private const string ID_IN_NAME = '/^([a-z][A-Za-z]*?)Ids?(?=[A-Z]|$)/';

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
        return 'domain-requirement:9';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/DomainDependencyReader.php'),
            base_path('tests/Architecture/Support/NameWordSplitter.php'),
            base_path('tests/Architecture/Support/OwnedNameReader.php'),
            base_path('tests/Support/NeededDomainReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        $tests = NeededDomainReader::isolatedTestFolders();

        return [...parent::paths(), ...self::domainFolders('routes'), ...$tests];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $isTestFile = str_contains($relative, '/tests/');
        $facts = [...self::columnFactsOf($file, $relative), ...self::routeFactsOf($file, $relative)];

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

            if ($marks !== [] && (! $isTestFile || $class instanceof Trait_)) {
                $facts[] = self::fact('marked', $domain, [$className], $marks);
            }

            if ($isTestFile) {
                array_push($marks, ...DomainDependencyReader::subjectsOf($class));
            }

            $attributeNames = array_map(
                static fn (Attribute $attribute): Name => $attribute->name,
                array_merge([], ...array_column($class->attrGroups, 'attrs')),
            );

            foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
                $used = DomainDependencyReader::fullNameOf($name);
                $usedDomain = self::domainOf($used);

                if ($isTestFile && str_starts_with($used, 'Domain\\Core\\')) {
                    continue;
                }

                if ($usedDomain !== '' && $usedDomain !== $domain) {
                    // PHP loads the class of an attribute only when somebody reads it, so it may be of an optional domain.
                    $isOptionalAttribute = ! $isTestFile && in_array($name, $attributeNames, true);
                    $usedMarks = $isOptionalAttribute ? [...$marks, $usedDomain] : $marks;

                    $facts[] = self::fact('uses', $domain, [$usedDomain], $usedMarks, "{$relative}:{$name->getStartLine()}");
                }
            }

            if ($isTestFile) {
                array_push($facts, ...self::nameFactsOf($class, $domain, $marks, $relative));

                continue;
            }

            if ($className !== '' && ParsedFile::isLoadable($className) && ParsedFile::matchesType($className, Model::class)) {
                $core = str_contains($className, 'Domain\\Core\\') ? ['core'] : [];

                $facts[] = self::fact('model', $domain, [$class->name?->toString() ?? ''], $core);
            }

            array_push(
                $facts,
                ...self::propertyFactsOf($class, $domain, $marks, $relative),
                ...self::nameFactsOf($class, $domain, $marks, $relative),
                ...self::contractFactsOf($class, $domain, $marks, $relative),
            );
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
        $byType = [];
        $all = array_merge([], ...array_values($facts));
        $marksByClass = self::marksByClassIn($all);

        foreach ($all as $fact) {
            $fact['marks'] = self::marksWithSubjects($fact['marks'], $marksByClass);
            $byType[$fact['type']][] = $fact;
        }

        $required = array_column($byType['requires'] ?? [], 'named', 'domain');
        $optional = array_column($byType['optional'] ?? [], 'named', 'domain');
        $faults = [];

        foreach ($byType['uses'] ?? [] as $use) {
            if (! self::isAllowed($use, $use['named'][0] ?? '', $required, $optional)) {
                $faults[] = "{$use['location']}\t{$use['domain']} uses {$use['named'][0]} without requiring it";
            }
        }

        array_push(
            $faults,
            ...self::idFaultsOf($byType, $required, $optional),
            ...self::keyFaultsOf($byType, $required, $optional),
            ...self::contractFaultsOf($byType, $required, $optional),
        );

        $unique = array_values(array_unique($faults));

        sort($unique);

        return $unique;
    }

    /**
     * The optional domains each marked class is marked for, by the full name of the class.
     *
     * @param  list<Fact>  $facts
     * @return array<string, list<string>>
     */
    private static function marksByClassIn(array $facts): array
    {
        $marked = array_filter($facts, static fn (array $fact): bool => $fact['type'] === 'marked');

        return array_column(
            array_map(static fn (array $fact): array => [$fact['named'][0] ?? '', $fact['marks']], $marked),
            1,
            0,
        );
    }

    /**
     * The marks, with the ones of a class that is tested in the place of its name.
     *
     * @param  list<string>  $marks
     * @param  array<string, list<string>>  $marksByClass
     * @return list<string>
     */
    private static function marksWithSubjects(array $marks, array $marksByClass): array
    {
        $domains = array_map(
            static fn (string $mark): array => str_contains($mark, '\\') ? $marksByClass[$mark] ?? [] : [$mark],
            $marks,
        );

        return array_merge([], ...$domains);
    }

    /**
     * Whether the domain requires the other one, or the class of the fact is marked for it as an optional one.
     *
     * @param  Fact  $fact
     * @param  string  $other
     * @param  array<string, list<string>>  $required
     * @param  array<string, list<string>>  $optional
     * @return bool
     */
    private static function isAllowed(array $fact, string $other, array $required, array $optional): bool
    {
        $marked = array_intersect($fact['marks'], $optional[$fact['domain']] ?? []);

        return in_array($other, [$fact['domain'], ...$required[$fact['domain']] ?? [], ...$marked], true);
    }

    /**
     * The ids of records of a domain that may not be known.
     *
     * @param  array<string, list<Fact>>  $byType
     * @param  array<string, list<string>>  $required
     * @param  array<string, list<string>>  $optional
     * @return list<string>
     */
    private static function idFaultsOf(array $byType, array $required, array $optional): array
    {
        $owners = self::modelOwnersIn($byType);
        $contractIds = array_map(static fn (array $fact): string => $fact['named'][0] ?? '', $byType['contract-id'] ?? []);
        $core = array_filter($byType['model'] ?? [], static fn (array $model): bool => $model['marks'] !== []);
        $free = [...$contractIds, ...array_map(static fn (array $model): string => $model['named'][0] ?? '', $core)];
        $faults = [];

        foreach ($byType['holds'] ?? [] as $hold) {
            $model = self::modelHeldBy($hold['named'][0] ?? '', $owners);
            $owner = self::declaresModel($byType, $hold['domain'], $model) ? $hold['domain'] : $owners[$model] ?? $hold['domain'];

            if (! in_array($model, $free, true) && ! self::isAllowed($hold, $owner, $required, $optional)) {
                $faults[] = "{$hold['location']}\t{$hold['domain']} holds an id of {$owner}'s {$model}";
            }
        }

        return $faults;
    }

    /**
     * Whether the domain has a model of that name itself, which is then the one it means.
     *
     * @param  array<string, list<Fact>>  $byType
     */
    private static function declaresModel(array $byType, string $domain, string $model): bool
    {
        return array_any(
            $byType['model'] ?? [],
            static fn (array $fact): bool => $fact['domain'] === $domain && ($fact['named'][0] ?? '') === $model,
        );
    }

    /**
     * The routes, texts, settings and tables of a domain that may not be known. A route is its domain's that declares
     * it, a table that of its model, and the key of a text or a setting starts with the name of its domain.
     *
     * @param  array<string, list<Fact>>  $byType
     * @param  array<string, list<string>>  $required
     * @param  array<string, list<string>>  $optional
     * @return list<string>
     */
    private static function keyFaultsOf(array $byType, array $required, array $optional): array
    {
        $domains = [];
        $tables = [];
        $routes = [];

        foreach (array_keys($required) as $domain) {
            $domains[Str::snake($domain)] = $domain;
        }

        foreach (self::modelOwnersIn($byType) as $model => $owner) {
            $tables[Str::snake(Str::pluralStudly($model))] = $owner;
        }

        foreach ($byType['route'] ?? [] as $route) {
            $routes[$route['named'][0] ?? ''] = $route['domain'];
        }

        $faults = [];

        foreach ($byType['key'] ?? [] as $use) {
            [$type, $key] = $use['named'];

            $owner = match ($type) {
                'route' => $routes[$key] ?? '',
                'table' => $tables[Str::before($key, ' ')] ?? '',
                default => str_contains($key, '.') ? $domains[Str::before($key, '.')] ?? '' : '',
            };

            if ($owner !== '' && ! self::isAllowed($use, $owner, $required, $optional)) {
                $faults[] = "{$use['location']}\t{$use['domain']} names the {$type} {$key} of {$owner} without requiring it";
            }
        }

        return $faults;
    }

    /**
     * The contracts named after a record of a domain that may not be known, which that domain alone fills in.
     *
     * @param  array<string, list<Fact>>  $byType
     * @param  array<string, list<string>>  $required
     * @param  array<string, list<string>>  $optional
     * @return list<string>
     */
    private static function contractFaultsOf(array $byType, array $required, array $optional): array
    {
        $owners = self::modelOwnersIn($byType);
        $filledBy = [];

        foreach ($byType['fills'] ?? [] as $fill) {
            foreach ($fill['named'] as $contract) {
                $filledBy[$contract][$fill['domain']] = true;
            }
        }

        $faults = [];

        foreach ($byType['contract'] ?? [] as $contract) {
            [$name] = $contract['named'];

            $words = NameWordSplitter::of(class_basename($name));

            foreach (array_keys($filledBy[$name] ?? []) as $filler) {
                $records = array_filter(
                    array_keys($owners, $filler, true),
                    static fn (string $model): bool => in_array(Str::lower($model), $words, true),
                );

                $isOnlyFiller = count($filledBy[$name]) === 1;

                if ($isOnlyFiller && $records !== [] && ! self::isAllowed($contract, $filler, $required, $optional)) {
                    $faults[] = "{$contract['location']}\t{$contract['domain']} declares ".class_basename($name)
                        .", which is about {$filler}'s ".implode(' and ', $records)." and only {$filler} fills in";
                }
            }
        }

        return $faults;
    }

    /**
     * The domain of each model, by the name of the model.
     *
     * @param  array<string, list<Fact>>  $byType
     * @return array<string, string>
     */
    private static function modelOwnersIn(array $byType): array
    {
        $owners = [];

        foreach ($byType['model'] ?? [] as $model) {
            $owners[$model['named'][0] ?? ''] = $model['domain'];
        }

        return $owners;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A domain knows only core and the domains it names in dependencies(). This code handles the subject of '
            .'another: move it to that domain, or to one that requires both. Name the domain in dependencies() only '
            .'where the use is right, also when another domain it requires requires it. A word is no fault, so a new '
            .'name repairs nothing.';
    }

    /**
     * @param  FactType  $type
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

        return [
            ...self::propertyFactsOf($class, self::ENGINE, [], $relative),
            ...self::nameFactsOf($class, self::ENGINE, [], $relative),
        ];
    }

    /**
     * The routes the file declares for its domain: the names in a file of routes and on its pages.
     *
     * @param  ParsedFile  $file
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function routeFactsOf(ParsedFile $file, string $relative): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $domain = self::domainOf($class->namespacedName?->toString() ?? '');

            foreach (NodeIndex::findInstanceOf($class->attrGroups, Attribute::class) as $attribute) {
                $name = $attribute->args[1]->value ?? null;

                if ($domain !== '' && $attribute->name->getLast() === 'Route' && $name instanceof String_) {
                    $facts[] = self::fact('route', $domain, [$name->value]);
                }
            }
        }

        if (self::regexMatch(self::DOMAIN_FOLDER, $relative, $matches) !== 1 || ! str_contains($relative, '/routes/')) {
            return $facts;
        }

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $name = $call->args[0] ?? null;
            $isName = $call->name instanceof Identifier && $call->name->toString() === 'name';

            if ($isName && $name instanceof Arg && $name->value instanceof String_) {
                $facts[] = self::fact('route', $matches[1], [$name->value->value]);
            }
        }

        return $facts;
    }

    /**
     * The facts of the keys a class names, and of the ids in the names of its methods, parameters and variables.
     *
     * @param  ClassLike  $class
     * @param  string  $holder
     * @param  list<string>  $marks
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function nameFactsOf(ClassLike $class, string $holder, array $marks, string $relative): array
    {
        $facts = [];

        foreach (OwnedNameReader::keysIn($class) as $key) {
            $facts[] = self::fact('key', $holder, [$key['type'], $key['key']], $marks, "{$relative}:{$key['line']}");
        }

        foreach (OwnedNameReader::localNamesOf($class) as $line => $names) {
            foreach ($names as $name) {
                if (self::regexMatch(self::ID_IN_NAME, $name, $found) === 1) {
                    $facts[] = self::fact('holds', $holder, [ucfirst($found[1])], $marks, "{$relative}:{$line}");
                }
            }
        }

        return $facts;
    }

    /**
     * The contract a class of a domain is, or the contracts it fills in.
     *
     * @param  ClassLike  $class
     * @param  string  $domain
     * @param  list<string>  $marks
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function contractFactsOf(ClassLike $class, string $domain, array $marks, string $relative): array
    {
        if ($class instanceof Interface_) {
            $name = $class->namespacedName?->toString() ?? '';

            return [self::fact('contract', $domain, [$name], $marks, "{$relative}:{$class->getStartLine()}")];
        }

        if ($class instanceof Class_ && $class->implements !== []) {
            $contracts = array_map(DomainDependencyReader::fullNameOf(...), array_values($class->implements));

            return [self::fact('fills', $domain, $contracts)];
        }

        return [];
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
                if (self::regexMatch(self::ID_IN_NAME, $name, $found) === 1) {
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
        return DomainClass::nameIn($class);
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
                        'a domain of an extension names the other one it uses, also of the same extension',
                        ['tests/Fixtures/ExtensionRequirements'],
                        [
                            "tests/Fixtures/ExtensionRequirements/ShipMooring.php:11\tCargoShips uses CargoPorts without requiring it",
                        ],
                    ),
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
                        'a class marked for an optional domain uses it and its API, as does the test of a marked class, and an unmarked one uses neither',
                        ['tests/Fixtures/OptionalRequirements'],
                        [
                            "tests/Fixtures/OptionalRequirements/Domains.php:26\tZebras uses Stables without requiring it",
                            "tests/Fixtures/OptionalRequirements/domain/Zebras/tests/StallTest.php:17\tZebras uses Stables without requiring it",
                            "tests/Fixtures/OptionalRequirements/domain/Zebras/tests/StallTest.php:26\tZebras uses Fields without requiring it",
                            "tests/Fixtures/OptionalRequirements/domain/Zebras/tests/StallTest.php:39\tZebras uses Stables without requiring it",
                        ],
                    ),
                    new FixtureCase(
                        'the word of another domain is no fault, in the name of a class, a method, a property, a parameter or a variable',
                        [
                            'tests/Fixtures/ForeignSubjects/Domain/Stables',
                            'tests/Fixtures/ForeignSubjects/Domain/Zebras/ZebrasDomain.php',
                            'tests/Fixtures/ForeignSubjects/Domain/Zebras/StableStripes.php',
                        ],
                        [],
                    ),
                    new FixtureCase(
                        'a route, a text, a setting, a table and a record id of a domain that is not required are found, and a contract about its record that it alone fills in; a class marked for it may know them',
                        ['tests/Fixtures/ForeignSubjects'],
                        [
                            "tests/Fixtures/ForeignSubjects/Domain/Zebras/StableSource.php:10\tZebras declares StableSource, which is about Stables's Stable and only Stables fills in",
                            "tests/Fixtures/ForeignSubjects/Domain/Zebras/ZebraReader.php:15\tZebras holds an id of Stables's Stable",
                            "tests/Fixtures/ForeignSubjects/Domain/Zebras/ZebraReader.php:17\tZebras names the route stables.show of Stables without requiring it",
                            "tests/Fixtures/ForeignSubjects/Domain/Zebras/ZebraReader.php:20\tZebras holds an id of Stables's Stable",
                            "tests/Fixtures/ForeignSubjects/Domain/Zebras/ZebraReader.php:22\tZebras names the text stables.title of Stables without requiring it",
                            "tests/Fixtures/ForeignSubjects/Domain/Zebras/ZebraReader.php:27\tZebras names the setting stables.most of Stables without requiring it",
                            "tests/Fixtures/ForeignSubjects/Domain/Zebras/ZebraReader.php:32\tZebras names the table stables of Stables without requiring it",
                        ],
                    ),
                ];
            }
        };
    }
}
