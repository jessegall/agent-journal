<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainClass;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain that reaches into another one past its API: it uses a class or a status the other keeps to itself, relates its
 * records to the other's, or reads what stands below the other's record. Each fault is "line<TAB>what reaches where".
 *
 * @phpstan-type Fact array{type: string, domain: string, names: list<string>, location: string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class ForeignUseValidator extends CodeValidator
{
    /**
     * What a domain offers: its root classes, events, contracts with the traits that fill them, the values its API takes
     * and gives back, the layouts and requests a child page extends, its script words, and its models as a type.
     */
    private const string OFFERED = '/^(?:\w+|(?:\w+\\\\)?(?:Events|Contracts|Concerns|Data|Dto|Resources|Enums|Exceptions|Models|Attributes)\\\\.+|Http\\\\(?:Layouts|Requests|Dialogs)\\\\.+)$/';

    /**
     * The reads of another domain's form request a domain may make: what its address says, without a query.
     */
    private const array ADDRESS_READS = ['recordId', 'place', 'runSubject'];

    /**
     * What a menu, a form or a policy of another domain may name as an address: a command, a menu or a tool.
     */
    private const string ADDRESSED = '/^(?:Commands|Http\\\\Menus|Mcp\\\\Tools)\\\\/';

    /**
     * The path of a menu, whose key and reference are its address.
     */
    private const string MENU = 'Http\\Menus\\';

    /**
     * The call that gives the address of a menu for a record.
     */
    private const string MENU_REFERENCE = 'reference';

    /**
     * A status, which only its own domain judges, unless it is the status of a contract others fill in.
     */
    private const string STATUS = '/\\\\Enums\\\\\w*Status$/';

    /**
     * A read the relation API generates, with the record it reads as its first group.
     */
    private const string GENERATED_READ = '/^(?:get|has|count|find|first|all)([A-Z]\w*)$/';

    /**
     * The calls that relate a model to another one.
     */
    private const array RELATION_CALLS = [
        'hasOne',
        'hasMany',
        'belongsTo',
        'belongsToMany',
        'hasOneThrough',
        'hasManyThrough',
        'morphOne',
        'morphMany',
        'morphToMany',
        'morphedByMany',
    ];

    /**
     * Domains that read their related records through APIs.
     */
    private const array API_RELATIONS = ['Plans', 'Tasks', 'Comments'];

    /**
     * The class every state extends; a state may yield a command of another domain.
     */
    private const string STATE_CLASS = 'ActorState';

    /**
     * The contract of a trigger of the script language, which may name the command a script waits for.
     */
    private const string TRIGGER_CONTRACT = 'ScriptTrigger';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'foreign-use:6';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $className = $class->namespacedName?->toString() ?? '';
            [$domain, $path] = self::pathOf($className);

            if ($domain === '') {
                continue;
            }

            if (DomainDependencyReader::isDomain($class)) {
                $facts[] = self::fact('requires', $domain, self::requiredDomainsOf($class));
            }

            if (str_starts_with($path, 'Contracts\\')) {
                $facts[] = self::fact('contract', $domain, [class_basename($path).'Status']);
            }

            if (str_starts_with($path, 'Models\\')) {
                $relations = self::relationNamesOf($class);

                $facts[] = self::fact('children', $domain, [
                    ...$relations,
                    ...self::relationReadersOf($class, $relations),
                ]);
            }

            array_push($facts, ...self::usesOf($class, $domain));
            array_push($facts, ...self::relationsOf($class, $domain));
            array_push($facts, ...self::recordReadsOf($class, $domain));
            array_push($facts, ...self::requestReadsOf($class, $domain));
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $children = [];
        $required = [];
        $contractStatuses = [];
        $faults = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact['type'] === 'children') {
                $children[$fact['domain']] = [...$children[$fact['domain']] ?? [], ...$fact['names']];
            }

            if ($fact['type'] === 'contract') {
                $contractStatuses[$fact['domain']][] = $fact['names'][0];
            }

            if ($fact['type'] === 'requires') {
                $required[$fact['domain']] = $fact['names'];
            }
        }

        foreach ($facts as $fileFacts) {
            foreach ($fileFacts as $fact) {
                $isChildRead = $fact['type'] === 'read' && self::isReadOf($fact['names'][1], $children[$fact['names'][0]] ?? []);

                if ($fact['type'] === 'fault') {
                    $faults[] = "{$fact['location']}\t{$fact['domain']} {$fact['names'][0]}";
                }

                $isForeignStatus = $fact['type'] === 'status'
                    && ! in_array(class_basename($fact['names'][1]), $contractStatuses[$fact['names'][0]] ?? [], true);

                if ($isForeignStatus) {
                    $faults[] = "{$fact['location']}\t{$fact['domain']} uses {$fact['names'][0]}'s {$fact['names'][1]}";
                }

                $isForeignRelation = $fact['type'] === 'relation'
                    && ! in_array($fact['names'][0], $required[$fact['domain']] ?? [], true);

                if ($isForeignRelation) {
                    $faults[] = "{$fact['location']}\t{$fact['domain']} relates its records to {$fact['names'][0]}'s {$fact['names'][1]}, a domain it does not require";
                }

                if ($fact['type'] === 'relation' && in_array($fact['domain'], self::API_RELATIONS, true)) {
                    $faults[] = "{$fact['location']}\t{$fact['domain']} reads {$fact['names'][0]}'s {$fact['names'][1]} through a relation";
                }

                if ($isChildRead) {
                    $faults[] = "{$fact['location']}\t{$fact['domain']} reads {$fact['names'][1]} of {$fact['names'][0]}'s record";
                }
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
        return 'Ask the other domain\'s API for what you need, or let it do the work: a helper, a status, a command and the '
            .'records below a record are its own. Plans, Tasks and Comments read related records through APIs. '
            .'Other models relate their records only to those of a domain they require.';
    }

    /**
     * The classes of other domains the class uses that those domains keep to themselves.
     *
     * @param  ClassLike  $class
     * @param  string  $domain
     * @return list<Fact>
     */
    private static function usesOf(ClassLike $class, string $domain): array
    {
        $isState = ($class->extends ?? null) instanceof Name && $class->extends->getLast() === self::STATE_CLASS;
        $isCommandUser = $isState || self::isTrigger($class);
        $facts = [];

        foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
            $full = DomainDependencyReader::fullNameOf($name);
            [$usedDomain, $path] = self::pathOf($full);

            if ($usedDomain === '' || $usedDomain === $domain || ($isCommandUser && str_starts_with($path, 'Commands\\'))) {
                continue;
            }

            if (self::regexMatch(self::STATUS, "\\{$path}") === 1) {
                $facts[] = self::fact('status', $domain, [$usedDomain, $path], (string) $name->getStartLine());
            } elseif (self::regexMatch(self::OFFERED, $path) !== 1 && ! self::isAddress($name, $path)) {
                $facts[] = self::fact('fault', $domain, ["uses {$usedDomain}'s {$path}"], (string) $name->getStartLine());
            }
        }

        return $facts;
    }

    /**
     * Whether the class is only named, as the address of a command, a menu or a tool, and not built, called or read.
     */
    private static function isAddress(Name $name, string $path): bool
    {
        if (self::regexMatch(self::ADDRESSED, $path) !== 1) {
            return false;
        }

        $use = $name->getAttribute('parent');
        $isMenu = str_starts_with($path, self::MENU);

        if ($use instanceof ClassConstFetch && $use->name instanceof Identifier) {
            return $isMenu || $use->name->toString() === 'class';
        }

        return $isMenu
            && $use instanceof StaticCall
            && $use->name instanceof Identifier
            && $use->name->toString() === self::MENU_REFERENCE;
    }

    /**
     * Whether the class is a trigger of the script language, whose source may be a command of another domain.
     */
    private static function isTrigger(ClassLike $class): bool
    {
        $contracts = $class instanceof Class_ ? $class->implements : [];

        return array_any(
            $contracts,
            static fn (Name $contract): bool => $contract->getLast() === self::TRIGGER_CONTRACT,
        );
    }

    /**
     * The names of the domains the domain class requires, as the domain of each class is named.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function requiredDomainsOf(ClassLike $class): array
    {
        $names = [];

        foreach (DomainDependencyReader::requiredOf($class) as $fetch) {
            $names[] = self::pathOf(DomainDependencyReader::classNamedBy($fetch))[0];
        }

        return $names;
    }

    /**
     * The relations from a model of the domain to one of another domain, as [the other domain, the related model].
     *
     * @param  ClassLike  $class
     * @param  string  $domain
     * @return list<Fact>
     */
    private static function relationsOf(ClassLike $class, string $domain): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($class, MethodCall::class) as $call) {
            $isRelation = $call->name instanceof Identifier && in_array($call->name->name, self::RELATION_CALLS, true);
            $related = $isRelation && ! $call->isPartialFunctionApplication() ? ($call->getArgs()[0]->value ?? null) : null;

            if (! $related instanceof ClassConstFetch || ! $related->class instanceof Name) {
                continue;
            }

            [$relatedDomain, $path] = self::pathOf(DomainDependencyReader::fullNameOf($related->class));

            if ($relatedDomain !== '' && $relatedDomain !== $domain) {
                $record = class_basename($path);

                $facts[] = self::fact('relation', $domain, [$relatedDomain, $record], (string) $call->getStartLine());
            }
        }

        return $facts;
    }

    /**
     * What the class reads from the records of other domains it is handed, by their parameters and properties.
     *
     * @param  ClassLike  $class
     * @param  string  $domain
     * @return list<Fact>
     */
    private static function recordReadsOf(ClassLike $class, string $domain): array
    {
        $held = [];
        $facts = [];

        foreach (self::foreignRequestRecordsOf($class, $domain) as $name => $owner) {
            $held[$name] = $owner;
        }

        foreach (NodeIndex::findInstanceOf($class, Param::class) as $parameter) {
            $typeName = $parameter->type instanceof NullableType ? $parameter->type->type : $parameter->type;
            $type = $typeName instanceof Name ? DomainDependencyReader::fullNameOf($typeName) : '';
            [$owner, $path] = self::pathOf($type);

            $isForeignRecord = $owner !== '' && $owner !== $domain && str_starts_with($path, 'Models\\');

            if ($isForeignRecord && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $held[$parameter->var->name] = $owner;
            }
        }

        if ($held === []) {
            return [];
        }

        $reads = [
            ...NodeIndex::findInstanceOf($class, MethodCall::class),
            ...NodeIndex::findInstanceOf($class, NullsafeMethodCall::class),
            ...NodeIndex::findInstanceOf($class, PropertyFetch::class),
        ];

        foreach ($reads as $read) {
            $owner = $held[self::heldNameOf($read->var)] ?? '';

            if ($owner !== '' && $read->name instanceof Identifier) {
                $facts[] = self::fact('read', $domain, [
                    $owner,
                    $read->name->toString(),
                ], (string) $read->getStartLine());
            }
        }

        return $facts;
    }

    /**
     * The locals that hold the record of another domain's form request, by their name: $profile in
     * $profile = $this->request->record().
     *
     * @param  ClassLike  $class
     * @param  string  $domain
     * @return array<string, string>
     */
    private static function foreignRequestRecordsOf(ClassLike $class, string $domain): array
    {
        $requests = self::foreignRequestsOf($class, $domain);
        $records = [];

        foreach (NodeIndex::findInstanceOf($class, Assign::class) as $assign) {
            $value = $assign->expr;
            $isRecordRead = $value instanceof MethodCall && $value->name instanceof Identifier && $value->name->toString() === 'record';
            $owner = $isRecordRead ? $requests[self::heldNameOf($value->var)] ?? '' : '';

            if ($owner !== '' && $assign->var instanceof Variable && is_string($assign->var->name)) {
                $records[$assign->var->name] = $owner;
            }
        }

        return $records;
    }

    /**
     * The other domains' form requests the class is handed, by their name, with the domain that owns each.
     *
     * @param  ClassLike  $class
     * @param  string  $domain
     * @return array<string, string>
     */
    private static function foreignRequestsOf(ClassLike $class, string $domain): array
    {
        $requests = [];

        foreach (NodeIndex::findInstanceOf($class, Param::class) as $parameter) {
            $type = $parameter->type instanceof Name ? DomainDependencyReader::fullNameOf($parameter->type) : '';
            [$owner, $path] = self::pathOf($type);
            $isForeignRequest = $owner !== '' && $owner !== $domain && str_starts_with($path, 'Http\\Requests\\');

            if ($isForeignRequest && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $requests[$parameter->var->name] = $owner;
            }
        }

        return $requests;
    }

    /**
     * A fault for each call on another domain's form request but what its address says: record() and every other read
     * run that domain's query.
     *
     * @param  ClassLike  $class
     * @param  string  $domain
     * @return list<Fact>
     */
    private static function requestReadsOf(ClassLike $class, string $domain): array
    {
        $requests = self::foreignRequestsOf($class, $domain);
        $facts = [];

        if ($requests === []) {
            return [];
        }

        foreach (NodeIndex::findInstanceOf($class, MethodCall::class) as $call) {
            $owner = $requests[self::heldNameOf($call->var)] ?? '';
            $method = $call->name instanceof Identifier ? $call->name->toString() : '';

            if ($owner !== '' && ! in_array($method, self::ADDRESS_READS, true)) {
                $facts[] = self::fact('fault', $domain, ["reads {$owner}'s record through its request with {$method}()"], (string) $call->getStartLine());
            }
        }

        return $facts;
    }

    /**
     * The name of the variable or of the own property a read starts at; empty for anything else.
     */
    private static function heldNameOf(Node $node): string
    {
        if ($node instanceof Variable && is_string($node->name)) {
            return $node->name;
        }

        $isClassProperty = $node instanceof PropertyFetch && $node->var instanceof Variable && $node->var->name === 'this';

        if ($isClassProperty && $node->name instanceof Identifier) {
            return $node->name->name;
        }

        return '';
    }

    /**
     * The relations the model declares.
     *
     * @param  ClassLike  $class
     * @return list<string>
     */
    private static function relationNamesOf(ClassLike $class): array
    {
        $relations = array_filter($class->getMethods(), self::isRelation(...));

        return array_values(
            array_map(static fn (ClassMethod $method): string => $method->name->toString(), $relations),
        );
    }

    /**
     * The model's public methods that read one of its relations, such as memberActorIds over members.
     *
     * @param  ClassLike  $class
     * @param  list<string>  $relations
     * @return list<string>
     */
    private static function relationReadersOf(ClassLike $class, array $relations): array
    {
        $readers = [];

        foreach ($class->getMethods() as $method) {
            $readsRelation = NodeIndex::findFirst($method->stmts ?? [], self::isRelationReadOnModel(?, $relations)) !== null;
            $isInstanceRead = $method->isPublic() && ! $method->isStatic() && ! in_array($method->name->toString(), $relations, true);

            if ($isInstanceRead && $readsRelation) {
                $readers[] = $method->name->toString();
            }
        }

        return $readers;
    }

    /**
     * Whether the node reads one of the model's own relations, by its name or a generated read of it.
     *
     * @param  Node  $node
     * @param  list<string>  $relations
     * @return bool
     */
    private static function isRelationReadOnModel(Node $node, array $relations): bool
    {
        $isOnSelf = ($node instanceof MethodCall || $node instanceof PropertyFetch)
            && $node->var instanceof Variable
            && $node->var->name === 'this'
            && $node->name instanceof Identifier;

        return $isOnSelf && self::isReadOf($node->name->toString(), $relations);
    }

    /**
     * Whether the name is one of the relations, or a generated read of one: getBulb, hasBulbs, countBulbs.
     *
     * @param  string  $name
     * @param  list<string>  $relations
     * @return bool
     */
    private static function isReadOf(string $name, array $relations): bool
    {
        if (self::regexMatch(self::GENERATED_READ, $name, $matches) !== 1) {
            return in_array($name, $relations, true);
        }

        $record = lcfirst($matches[1]);

        return in_array($record, $relations, true) || in_array(Str::plural($record), $relations, true);
    }

    /**
     * Whether the method gives back a relation.
     */
    private static function isRelation(ClassMethod $method): bool
    {
        return $method->returnType instanceof Name
            && self::regexMatch('/^(?:Has|Belongs)[A-Za-z]*$/', $method->returnType->getLast()) === 1;
    }

    /**
     * The domain of a full class name and its path inside that domain, both empty outside every domain.
     *
     * @param  string  $class
     * @return array{string, string}
     */
    private static function pathOf(string $class): array
    {
        return DomainClass::of($class)
            ->filter(static fn (DomainClass $found): bool => $found->rest !== '')
            ->map(static fn (DomainClass $found): array => [$found->name, $found->rest])
            ->getOrElse(['', '']);
    }

    /**
     * @param  string  $type
     * @param  string  $domain
     * @param  list<string>  $names
     * @param  string  $location
     * @return Fact
     */
    private static function fact(string $type, string $domain, array $names, string $location = ''): array
    {
        return [
            'type' => $type,
            'domain' => $domain,
            'names' => $names,
            'location' => $location,
        ];
    }

    // ----------[ Tests ]----------

    /**
     * A domain that reaches past another one's API is found in each way it can.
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
                        'a domain of an extension reaches another of the same extension only through what that one offers',
                        ['tests/Fixtures/ExtensionUses'],
                        [
                            "12\tCargoShips uses CargoPorts's Support\\TideReader",
                        ],
                    ),
                    new FixtureCase(
                        'a helper, a status, a command, a relation to a domain not required and a read below a record, also through a method of the record, a nullable record and a request\'s record, are found, and so is any read of a request but its id; the API, an event, a value, a record\'s own column, a relation to a required domain, the status of a contract it fills in, a command a state yields and one a trigger of a script waits for are not, nor a command, a menu and a tool named as an address and what the address of a request says',
                        ['tests/Fixtures/ForeignUses'],
                        [
                            "33\tShades uses Lamps's Commands\\DimLampCommand",
                            "16\tShades relates its records to Lamps's Lamp, a domain it does not require",
                            "22\tShades uses Lamps's Support\\WattReader",
                            "27\tShades uses Lamps's Enums\\LampStatus",
                            "32\tShades uses Lamps's Commands\\DimLampCommand",
                            "37\tShades reads bulbs of Lamps's record",
                            "42\tShades reads getBulbs of Lamps's record",
                            "57\tShades reads getBulbs of Lamps's record",
                            "50\tShades reads bulbIds of Lamps's record",
                            "55\tShades reads Lamps's record through its request with record()",
                        ],
                    ),
                    new FixtureCase(
                        'a relation from Plans also fails when the related domain is required',
                        ['tests/Fixtures/ForeignRelations'],
                        ["15\tPlans reads Tasks's Task through a relation"],
                    ),
                ];
            }
        };
    }
}
