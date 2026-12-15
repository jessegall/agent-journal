<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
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
     * The domain of a class and its path inside it: Domain\<Name>\<path>, also inside a fixture's namespace.
     */
    private const string DOMAIN_CLASS = '/(?:^|\\\\)Domain\\\\(?:Core\\\\)?([A-Z][A-Za-z]*)\\\\(.+)$/';

    /**
     * What a domain offers: its root classes, events, contracts with the traits that fill them, the values its API takes
     * and gives back, the layouts and requests a child page extends, its script words, and its models as a type.
     */
    private const string OFFERED = '/^(?:\w+|(?:\w+\\\\)?(?:Events|Contracts|Concerns|Data|Dtos|Resources|Enums|Exceptions|Scripting|Models|Attributes)\\\\.+|Http\\\\(?:Layouts|Requests)\\\\.+)$/';

    /**
     * A status, which only its own domain judges.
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
    ];

    /**
     * The class every state extends; a state may yield a command of another domain.
     */
    private const string STATE_CLASS = 'ActorState';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'foreign-use:1';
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

            if (str_starts_with($path, 'Models\\')) {
                $facts[] = self::fact('children', $domain, self::relationNamesOf($class));
            }

            array_push($facts, ...self::usesOf($class, $domain));
            array_push($facts, ...self::relationsOf($class, $domain));
            array_push($facts, ...self::recordReadsOf($class, $domain));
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
        $faults = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact['type'] === 'children') {
                $children[$fact['domain']] = [
                    ...$children[$fact['domain']] ?? [],
                    ...$fact['names'],
                ];
            }
        }

        foreach ($facts as $fileFacts) {
            foreach ($fileFacts as $fact) {
                $isChildRead = $fact['type'] === 'read' && self::isReadOf($fact['names'][1], $children[$fact['names'][0]] ?? []);

                if ($fact['type'] === 'fault') {
                    $faults[] = "{$fact['location']}\t{$fact['domain']} {$fact['names'][0]}";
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
            .'records below a record are its own. Keep a link to its record as an id, never as a relation.';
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
        $facts = [];

        foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
            $full = DomainDependencyReader::fullNameOf($name);
            [$usedDomain, $path] = self::pathOf($full);

            if ($usedDomain === '' || $usedDomain === $domain || ($isState && str_starts_with($path, 'Commands\\'))) {
                continue;
            }

            if (self::regexMatch(self::OFFERED, $path) !== 1 || self::regexMatch(self::STATUS, "\\{$path}") === 1) {
                $facts[] = self::fact('fault', $domain, ["uses {$usedDomain}'s {$path}"], (string) $name->getStartLine());
            }
        }

        return $facts;
    }

    /**
     * The relations from a model of the domain to one of another domain.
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
            $related = $isRelation && ! $call->isFirstClassCallable() ? ($call->getArgs()[0]->value ?? null) : null;

            if (! $related instanceof ClassConstFetch || ! $related->class instanceof Name) {
                continue;
            }

            [$relatedDomain, $path] = self::pathOf(DomainDependencyReader::fullNameOf($related->class));

            if ($relatedDomain !== '' && $relatedDomain !== $domain) {
                $record = class_basename($path);

                $facts[] = self::fact('fault', $domain, ["relates its records to {$relatedDomain}'s {$record}"], (string) $call->getStartLine());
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

        foreach (NodeIndex::findInstanceOf($class, Param::class) as $parameter) {
            $type = $parameter->type instanceof Name ? DomainDependencyReader::fullNameOf($parameter->type) : '';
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

        return array_values(array_map(static fn (ClassMethod $method): string => $method->name->toString(), $relations));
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
        if (self::regexMatch(self::DOMAIN_CLASS, $class, $matches) === 1) {
            return [
                $matches[1],
                $matches[2],
            ];
        }

        return [
            '',
            '',
        ];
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
                        'a helper, a status, a command, a relation and a read below a record are found; the API, an event, a value, a record\'s own column and a command a state yields are not',
                        [
                            'tests/Fixtures/ForeignUses',
                        ],
                        [
                            "16\tShades relates its records to Lamps's Lamp",
                            "21\tShades uses Lamps's Support\\WattReader",
                            "26\tShades uses Lamps's Enums\\LampStatus",
                            "31\tShades uses Lamps's Commands\\DimLampCommand",
                            "36\tShades reads bulbs of Lamps's record",
                            "41\tShades reads getBulbs of Lamps's record",
                        ],
                    ),
                ];
            }
        };
    }
}
