<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Architecture\Support\ScopeMethodReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Queries written outside their model do no more than chain its scopes and read, since every filter or order is a
 * named scope. Per file it gives the scopes, relations and traits of its models and traits, and each query chain as
 * data; across files it judges the chains.
 *
 * @phpstan-type Chain array{0: 'chain', 1: int, 2: string|null, 3: string|null, 4: string|null, 5: list<string|null>}
 * @phpstan-type Fact Chain|array{'traitTraits'|'modelTraits', string, list<string>}|array{'traitScope'|'scope'|'parent', string, string}|array{'relation', string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class OutsideQueryValidator extends CodeValidator
{
    /**
     * The calls a query outside its model may end in or pass through: reads, bounds, locks and aggregates, and the key
     * reads, which name rows by their identity as find does; no filter on another column.
     */
    private const array ALLOWED_READS = [
        'first',
        'firstOr',
        'firstOrFail',
        'option',
        'sole',
        'find',
        'findOr',
        'findOrFail',
        'findMany',
        'get',
        'exists',
        'doesntExist',
        'count',
        'max',
        'min',
        'sum',
        'avg',
        'pluck',
        'value',
        'cursor',
        'paginate',
        'simplePaginate',
        'cursorPaginate',
        'chunk',
        'chunkById',
        'each',
        'lazy',
        'lazyById',
        'readLimit',
        'readUpTo',
        'readExactly',
        'readExactlyOf',
        'readAll',
        'readInChunks',
        'lockForUpdate',
        'locked',
        'sharedLock',
        'getModels',
        'whereKey',
        'whereKeyNot',
        'limit',
        'take',
        'latest',
        'oldest',
        'distinct',
        'lock',
        'when',
        'keys',
    ];

    /**
     * The reads that hand back rows or a value, and the writes to the rows the scopes chose: the chain past one of them
     * works on what it read, not on the query.
     */
    private const array ENDING_READS = [
        'first',
        'firstOr',
        'firstOrFail',
        'option',
        'sole',
        'find',
        'findOr',
        'findOrFail',
        'findMany',
        'get',
        'exists',
        'doesntExist',
        'count',
        'max',
        'min',
        'sum',
        'avg',
        'pluck',
        'value',
        'paginate',
        'simplePaginate',
        'cursorPaginate',
        'getModels',
        'cursor',
        'update',
        'delete',
        'insert',
        'upsert',
        'increment',
        'decrement',
    ];

    /** The builder calls that filter, order, join or shape a query, which a relation read from outside never makes. */
    private const string BUILDER_FILTER = '/^(where|orWhere|orderBy|latest|oldest|select|limit|take|skip|offset|join|leftJoin|rightJoin'
        .'|crossJoin|groupBy|having|with|has|doesntHave|distinct|inRandomOrder|reorder)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'outside-queries:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::isDomainTest($file->path)) {
            return [];
        }

        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Trait_::class) as $trait) {
            if ($trait->namespacedName === null) {
                continue;
            }

            $name = $trait->namespacedName->toString();

            $facts[] = [
                'traitTraits',
                $name,
                self::traitsOf($trait),
            ];

            foreach ($trait->getMethods() as $method) {
                if (ScopeMethodReader::isMarkedScope($method)) {
                    $facts[] = [
                        'traitScope',
                        $name,
                        $method->name->toString(),
                    ];
                }
            }
        }

        foreach (ModelClassReader::in($file) as $class) {
            if ($class->namespacedName === null) {
                continue;
            }

            $model = $class->namespacedName->toString();

            $facts[] = [
                'modelTraits',
                $model,
                self::traitsOf($class),
            ];

            $facts[] = [
                'parent',
                $model,
                $class->extends?->toString() ?? '',
            ];

            foreach ($class->getMethods() as $method) {
                if (ScopeMethodReader::isMarkedScope($method)) {
                    $facts[] = [
                        'scope',
                        $model,
                        $method->name->toString(),
                    ];
                }

                if (self::isRelation($method)) {
                    $facts[] = [
                        'relation',
                        $method->name->toString(),
                    ];
                }
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $parent = $call->getAttribute('parent');

            if (! $parent instanceof MethodCall || $parent->var !== $call) {
                $facts[] = self::chainOf($call);
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Filter and order through a scope of the model, then read.';
    }

    /**
     * The chains that reach into a model from outside, as "file:line<TAB>fault", from each file's facts.
     *
     * @param  array<string, list<Fact>>  $factsByFile
     * @return list<string>
     */
    public static function faultsOf(array $factsByFile): array
    {
        [$scopes, $relations, $modelTraits] = self::contextOf($factsByFile);
        $faults = [];

        foreach ($factsByFile as $file => $facts) {
            foreach ($facts as $fact) {
                if ($fact[0] !== 'chain') {
                    continue;
                }

                $fault = self::faultOfChain($fact, $scopes, $relations, $modelTraits);

                if ($fault !== null) {
                    $faults[] = "{$file}:{$fact[1]}\t{$fault}";
                }
            }
        }

        return $faults;
    }

    /**
     * Every model's scopes, its own and its traits', every relation name, and every model's traits.
     *
     * @param  array<string, list<Fact>>  $factsByFile
     * @return array{array<string, list<string>>, array<string, true>, array<string, list<string>>}
     */
    private static function contextOf(array $factsByFile): array
    {
        $scopes = [];
        $traitScopes = [];
        $modelTraits = [];
        $relations = [];
        $traitTraits = [];
        $parents = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
                match ($fact[0]) {
                    'traitTraits' => $traitTraits[$fact[1]] = $fact[2],
                    'traitScope' => $traitScopes[$fact[1]][] = $fact[2],
                    'modelTraits' => $modelTraits[$fact[1]] = $fact[2],
                    'parent' => $parents[$fact[1]] = $fact[2],
                    'scope' => $scopes[$fact[1]][] = $fact[2],
                    'relation' => $relations[$fact[1]] = true,
                    default => null,
                };
            }
        }

        foreach ($modelTraits as $model => $traits) {
            $modelTraits[$model] = self::allTraits($traits, $traitTraits);

            $scopes[$model] ??= [];

            foreach ($modelTraits[$model] as $trait) {
                array_push($scopes[$model], ...($traitScopes[$trait] ?? []));
            }
        }

        foreach (array_keys($modelTraits) as $model) {
            $scopes[$model] = [
                ...$scopes[$model],
                ...self::inheritedScopes($model, $parents, $scopes),
            ];
        }

        return [
            $scopes,
            $relations,
            $modelTraits,
        ];
    }

    /**
     * The scopes the model's parents declare, up the chain of the models the facts hold.
     *
     * @param  string  $model
     * @param  array<string, string>  $parents
     * @param  array<string, list<string>>  $scopes
     * @return list<string>
     */
    private static function inheritedScopes(string $model, array $parents, array $scopes): array
    {
        $inherited = [];

        for ($parent = $parents[$model] ?? ''; $parent !== '' && isset($scopes[$parent]); $parent = $parents[$parent] ?? '') {
            array_push($inherited, ...$scopes[$parent]);
        }

        return $inherited;
    }

    /**
     * The chain that ends in the call, as data: its line, its writer, the model its query() names, or its writer for a
     * chain that starts at a method of its own, its first call's
     * name and the names of its calls, a dynamic one as null.
     *
     * @param  MethodCall  $last
     * @return Chain
     */
    private static function chainOf(MethodCall $last): array
    {
        $names = [];
        $root = $last;

        while ($root instanceof MethodCall) {
            array_unshift($names, $root->name instanceof Node\Identifier ? $root->name->toString() : null);

            $root = $root->var;
        }

        $isQuery = $root instanceof StaticCall && $root->class instanceof Name && $root->name instanceof Node\Identifier
            && $root->name->toString() === 'query';

        $writer = self::enclosingClassName($last);
        $isInstanceCall = $root instanceof Variable && $root->name === 'this';

        $model = match (true) {
            $isQuery => ltrim($root->class->toString(), '\\'),
            $isInstanceCall => $writer,
            default => null,
        };

        return [
            'chain',
            $last->getStartLine(),
            $writer,
            $model,
            $names[0] ?? null,
            $names,
        ];
    }

    /**
     * Why the chain reaches into a model from outside, or null when it does not.
     *
     * @param  Chain  $chain
     * @param  array<string, list<string>>  $scopes
     * @param  array<string, true>  $relations
     * @param  array<string, list<string>>  $modelTraits
     * @return string|null
     */
    private static function faultOfChain(array $chain, array $scopes, array $relations, array $modelTraits): string|null
    {
        [, , $writer, $model, $first, $links] = $chain;

        if ($model !== null && in_array($model, ['self', 'static', 'parent'], true)) {
            return null;
        }

        if ($model === null && $first !== null && isset($relations[$first])) {
            $model = 'a relation '.$first;
            $links = array_slice($links, 1);
        }

        if ($model === null || ! isset($scopes[$model]) && ! str_starts_with($model, 'a relation ')) {
            return null;
        }

        $isDomainModel = $writer === $model || in_array($writer, $modelTraits[$model] ?? [], true);

        if ($isDomainModel || self::isTraitOfAModel($writer, $modelTraits)) {
            return null;
        }

        foreach ($links as $name) {
            if ($name === null || in_array($name, self::ENDING_READS, true)) {
                return null;
            }

            if (in_array($name, self::ALLOWED_READS, true)) {
                continue;
            }

            if (! isset($scopes[$model]) && self::regexMatch(self::BUILDER_FILTER, $name) !== 1) {
                return null;
            }

            if (isset($scopes[$model]) && in_array($name, $scopes[$model], true)) {
                continue;
            }

            if (! isset($scopes[$model]) && self::isAnyScope($name, $scopes)) {
                continue;
            }

            return "query of {$model} calls {$name}: filter and order through a scope of the model, then read";
        }

        return null;
    }

    /**
     * Whether the file is one of a domain's tests, which arrange rows as they need; the rule is for the code.
     */
    private static function isDomainTest(string $file): bool
    {
        return self::regexMatch('#(^|/)domain/(?:Core/)?[^/]+/tests/#', $file) === 1;
    }

    /**
     * Whether a model method returns one of Laravel's relations.
     */
    private static function isRelation(ClassMethod $method): bool
    {
        $returned = $method->returnType;

        return $returned instanceof Name && in_array($returned->getLast(), ModelClassReader::RELATION_TYPES, true);
    }

    /**
     * Whether a name is a scope of any model, as a relation's chain may call its related model's scopes.
     *
     * @param  string  $name
     * @param  array<string, list<string>>  $scopes
     * @return bool
     */
    private static function isAnyScope(string $name, array $scopes): bool
    {
        return array_any($scopes, in_array($name, ?, true));
    }

    /**
     * @param  string|null  $writer
     * @param  array<string, list<string>>  $modelTraits
     * @return bool
     */
    private static function isTraitOfAModel(string|null $writer, array $modelTraits): bool
    {
        return $writer !== null && array_any($modelTraits, in_array($writer, ?, true));
    }

    /**
     * @param  Class_|Trait_  $class
     * @return list<string>
     */
    private static function traitsOf(Class_|Trait_ $class): array
    {
        $names = [];

        foreach ($class->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                $names[] = $trait->toString();
            }
        }

        return $names;
    }

    /**
     * The traits and the traits they use in turn.
     *
     * @param  list<string>  $traits
     * @param  array<string, list<string>>  $traitTraits
     * @return list<string>
     */
    private static function allTraits(array $traits, array $traitTraits): array
    {
        $all = [];

        while ($traits !== []) {
            $trait = array_shift($traits);

            if (in_array($trait, $all, true)) {
                continue;
            }

            $all[] = $trait;

            array_push($traits, ...($traitTraits[$trait] ?? []));
        }

        return $all;
    }

    /**
     * The class or trait a node is written in, or null outside one.
     */
    private static function enclosingClassName(Node $node): string|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent !== null && ! $parent instanceof ClassLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent?->namespacedName?->toString();
    }

    // ----------[ Tests ]----------

    /**
     * Outside its own model, a query chains only the model's scopes and then a read, so every way a model is filtered or
     * ordered is named on the model. OutsideQueryValidator lists every other.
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
                    new FixtureCase('no query filters or orders outside its model', ['tests/Fixtures/OutsideQueries'], [
                        [
                            'modelTraits',
                            'Tests\Fixtures\OutsideQueries\Note',
                            [],
                        ],
                        [
                            'parent',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'Illuminate\Database\Eloquent\Model',
                        ],
                        [
                            'scope',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'byAuthor',
                        ],
                        [
                            'scope',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'newestFirst',
                        ],
                        [
                            'chain',
                            25,
                            'Tests\Fixtures\OutsideQueries\Note',
                            'self',
                            'where',
                            [
                                'where',
                                'latest',
                                'limit',
                                'get',
                                'all',
                            ],
                        ],
                        [
                            'chain',
                            36,
                            'Tests\Fixtures\OutsideQueries\Note',
                            null,
                            'where',
                            [
                                'where',
                            ],
                        ],
                        [
                            'chain',
                            45,
                            'Tests\Fixtures\OutsideQueries\Note',
                            null,
                            'latest',
                            [
                                'latest',
                            ],
                        ],
                        [
                            'chain',
                            15,
                            'Tests\Fixtures\OutsideQueries\NoteReader',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'byAuthor',
                            [
                                'byAuthor',
                                'newestFirst',
                                'first',
                            ],
                        ],
                        [
                            'chain',
                            20,
                            'Tests\Fixtures\OutsideQueries\NoteReader',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'whereKey',
                            [
                                'whereKey',
                                'lockForUpdate',
                                'firstOrFail',
                            ],
                        ],
                        [
                            'chain',
                            25,
                            'Tests\Fixtures\OutsideQueries\NoteReader',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'where',
                            [
                                'where',
                                'first',
                            ],
                        ],
                        [
                            'chain',
                            30,
                            'Tests\Fixtures\OutsideQueries\NoteReader',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'byAuthor',
                            [
                                'byAuthor',
                                'orderBy',
                                'first',
                            ],
                        ],
                        [
                            'chain',
                            35,
                            'Tests\Fixtures\OutsideQueries\NoteReader',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'byAuthor',
                            [
                                'byAuthor',
                                'latest',
                                'take',
                                'first',
                            ],
                        ],
                    ]),
                    new FixtureCase('a raw filter or order from outside is listed and scopes key reads and the models are not', ['tests/Fixtures/OutsideQueries'], [
                        [
                            'modelTraits',
                            'Tests\Fixtures\OutsideQueries\Note',
                            [],
                        ],
                        [
                            'parent',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'Illuminate\Database\Eloquent\Model',
                        ],
                        [
                            'scope',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'byAuthor',
                        ],
                        [
                            'scope',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'newestFirst',
                        ],
                        [
                            'chain',
                            25,
                            'Tests\Fixtures\OutsideQueries\Note',
                            'self',
                            'where',
                            [
                                'where',
                                'latest',
                                'limit',
                                'get',
                                'all',
                            ],
                        ],
                        [
                            'chain',
                            36,
                            'Tests\Fixtures\OutsideQueries\Note',
                            null,
                            'where',
                            [
                                'where',
                            ],
                        ],
                        [
                            'chain',
                            45,
                            'Tests\Fixtures\OutsideQueries\Note',
                            null,
                            'latest',
                            [
                                'latest',
                            ],
                        ],
                        [
                            'chain',
                            15,
                            'Tests\Fixtures\OutsideQueries\NoteReader',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'byAuthor',
                            [
                                'byAuthor',
                                'newestFirst',
                                'first',
                            ],
                        ],
                        [
                            'chain',
                            20,
                            'Tests\Fixtures\OutsideQueries\NoteReader',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'whereKey',
                            [
                                'whereKey',
                                'lockForUpdate',
                                'firstOrFail',
                            ],
                        ],
                        [
                            'chain',
                            25,
                            'Tests\Fixtures\OutsideQueries\NoteReader',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'where',
                            [
                                'where',
                                'first',
                            ],
                        ],
                        [
                            'chain',
                            30,
                            'Tests\Fixtures\OutsideQueries\NoteReader',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'byAuthor',
                            [
                                'byAuthor',
                                'orderBy',
                                'first',
                            ],
                        ],
                        [
                            'chain',
                            35,
                            'Tests\Fixtures\OutsideQueries\NoteReader',
                            'Tests\Fixtures\OutsideQueries\Note',
                            'byAuthor',
                            [
                                'byAuthor',
                                'latest',
                                'take',
                                'first',
                            ],
                        ],
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Filter and order each through a scope of its model: ';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/OutsideQueries';

            #[TimeLimit(seconds: 20, reason: 'A cold scan cache parses every PHP file of app and domain.')]
            public function test_no_query_filters_or_orders_outside_its_model(): void
            {
                $output = $this->validateOutput('app', 'domain');

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }

            public function test_a_raw_filter_or_order_from_outside_is_listed_and_scopes_key_reads_and_the_models_are_not(): void
            {
                preg_match_all('/\tquery of \S+ calls (\w+)/', $this->validateOutput(self::FIXTURE), $listed);

                $this->assertSame(['where', 'orderBy'], $listed[1]);
            }

            /**
             * @param  string  ...$paths
             * @return string
             */
            private function validateOutput(string ...$paths): string
            {
                $facts = self::validatorFindings(OutsideQueryValidator::class, array_values($paths));

                return implode("\n", OutsideQueryValidator::faultsOf($facts));
            }
        };
    }
}
