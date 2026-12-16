<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Trait_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The indexes the models' queries want. Per file it gives the indexes a create migration declares, the column use of
 * each scope of a model or trait, and each query chain with the column use of every call; across files it names each
 * query no index serves with the index it wants: equality columns first, then the range or order column.
 *
 * @phpstan-type Use array{equal: list<string>, ranged: list<string>, scopes: list<string>}
 *
 * @extends CodeValidator<list<mixed>>
 */
final readonly class ScopeIndexValidator extends CodeValidator
{
    /**
     * The builder calls that match a column against one value or a set of values.
     */
    private const array EQUALITY_CALLS = [
        'where',
        'whereIn',
        'whereNotIn',
        'whereNull',
        'whereNotNull',
        'whereKey',
        'whereKeyNot',
    ];

    /**
     * The builder calls that bound a column to a range.
     */
    private const array RANGE_CALLS = [
        'whereBetween',
        'whereNotBetween',
        'whereDate',
        'whereTime',
        'whereColumn',
        'whereLike',
    ];

    /**
     * The builder calls that order on a column, with the column each takes when it names none.
     */
    private const array ORDER_CALLS = [
        'orderBy' => null,
        'orderByDesc' => null,
        'latest' => 'created_at',
        'oldest' => 'created_at',
    ];

    /**
     * The comparison operators of a three-part where that still match one value.
     */
    private const array EQUAL_OPERATORS = [
        '=',
        '==',
        '!=',
        '<>',
        'is',
        'is not',
    ];

    /**
     * The index calls.
     */
    private const array INDEX_CALLS = [
        'index',
        'unique',
        'primary',
    ];

    /**
     * The morph calls.
     */
    private const array MORPH_CALLS = [
        'morphs',
        'ulidMorphs',
        'uuidMorphs',
        'nullableMorphs',
        'nullableUlidMorphs',
    ];

    /**
     * The sql index.
     */
    private const string SQL_INDEX = '/CREATE\s+(?:UNIQUE\s+)?INDEX\s+\w+\s+ON\s+(\w+)\s*'
        .'(?:USING\s+\w+\s*)?\(([^)]*)\)/i';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'scope-indexes:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_contains($file->path, '/migrations/')) {
            return $this->migrationFacts($file);
        }

        $isDomainTest = self::regexMatch('#(^|/)domain/(?:Core/)?[^/]+/tests/#', $file->path) === 1;
        $isQueryCode = str_contains($file->code, '::query()') || str_contains($file->code, '#[Scope]');

        if ($isDomainTest || ! $isQueryCode) {
            return [];
        }

        return [
            ...$this->traitFacts($file),
            ...$this->modelFacts($file),
            ...$this->queryFacts($file),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Add the index the query wants to its table\'s create migration.';
    }

    /**
     * The queries no index serves, as "file:line<TAB>table: index (columns) for the query", from each file's facts.
     *
     * @param  array<string, list<list<mixed>>>  $factsByFile
     * @return list<string>
     */
    public static function faultsOf(array $factsByFile): array
    {
        $indexes = [];
        $traitScopes = [];
        $models = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
                match ($fact[0]) {
                    'index' => $indexes[$fact[1]][] = $fact[2],
                    'trait' => $traitScopes[$fact[1]][$fact[2]] = $fact[3],
                    'model' => $models[$fact[1]] = [
                        'table' => $fact[2],
                        'traits' => $fact[3],
                        'scopes' => $fact[4],
                    ],
                    default => null,
                };
            }
        }

        $models = self::withTraitScopes($models, $traitScopes);
        $faults = [];

        foreach ($factsByFile as $file => $facts) {
            foreach ($facts as $fact) {
                if ($fact[0] === 'query' && isset($models[$fact[2]])) {
                    $fault = self::faultOfQuery($fact, $models[$fact[2]], $indexes);

                    if ($fault !== null) {
                        $faults[] = "{$file}:{$fact[1]}\t{$fault}";
                    }
                }
            }
        }

        return array_values(array_unique($faults));
    }

    /**
     * The indexes of the file's create migrations and raw index statements, as ['index', table, columns].
     *
     * @param  ParsedFile  $file
     * @return list<list<mixed>>
     */
    private function migrationFacts(ParsedFile $file): array
    {
        $facts = [];

        self::regexMatchAll(self::SQL_INDEX, $file->code, $raw, PREG_SET_ORDER);

        foreach ($raw as [, $table, $columns]) {
            $facts[] = [
                'index',
                $table,
                array_map(self::sqlColumn(...), explode(',', $columns)),
            ];
        }

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $create) {
            $table = $create->getArgs()[0]->value ?? null;

            if (! $create->name instanceof Node\Identifier || $create->name->toString() !== 'create') {
                continue;
            }

            if (! $table instanceof Node\Scalar\String_) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf([$create], MethodCall::class) as $call) {
                $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
                $declared = self::declaredIndexOf($call, $name);

                if ($declared !== []) {
                    $facts[] = [
                        'index',
                        $table->value,
                        $declared,
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * The scopes of each trait the file declares, as ['trait', trait, scope, use].
     *
     * @param  ParsedFile  $file
     * @return list<list<mixed>>
     */
    private function traitFacts(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Trait_::class) as $trait) {
            foreach ($trait->getMethods() as $method) {
                if (self::isScope($method) && $trait->namespacedName !== null) {
                    $name = $trait->namespacedName->toString();

                    $facts[] = [
                        'trait',
                        $name,
                        $method->name->toString(),
                        self::useOf($method),
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * Each model the file declares, as ['model', class, table, traits, use of each scope].
     *
     * @param  ParsedFile  $file
     * @return list<list<mixed>>
     */
    private function modelFacts(ParsedFile $file): array
    {
        $facts = [];

        foreach (ModelClassReader::in($file) as $class) {
            $scopes = [];

            foreach ($class->getMethods() as $method) {
                if (self::isScope($method)) {
                    $scopes[$method->name->toString()] = self::useOf($method);
                }
            }

            $name = $class->namespacedName?->toString();

            $facts[] = [
                'model',
                $name,
                self::tableOf($class),
                self::traitsOf($class),
                $scopes,
            ];
        }

        return $facts;
    }

    /**
     * Each query the file starts with Model::query(), as ['query', line, model, calls], each call with its column use.
     *
     * @param  ParsedFile  $file
     * @return list<list<mixed>>
     */
    private function queryFacts(ParsedFile $file): array
    {
        $facts = [];
        $seen = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $sameClass = $class->namespacedName?->toString() ?? '';

            foreach (NodeIndex::findInstanceOf([$class], MethodCall::class) as $call) {
                $model = self::rootModelOf($call, $sameClass);
                $parent = $call->getAttribute('parent');
                $isOutermost = ! $parent instanceof MethodCall || $parent->var !== $call;

                if ($model === null || ! $isOutermost || isset($seen[spl_object_id($call)])) {
                    continue;
                }

                $seen[spl_object_id($call)] = true;

                $facts[] = [
                    'query',
                    $call->getStartLine(),
                    $model,
                    self::callsOf($call),
                ];
            }
        }

        return $facts;
    }

    /**
     * The fault of one query no index serves, or none.
     *
     * @param  list<mixed>  $query
     * @param  array{table: string, traits: list<string>, scopes: array<string, Use>}  $model
     * @param  array<string, list<list<string>>>  $indexes
     * @return string|null
     */
    private static function faultOfQuery(array $query, array $model, array $indexes): string|null
    {
        $table = $model['table'];

        $use = [
            'equal' => [],
            'ranged' => [],
            'scopes' => [],
        ];

        $names = [];

        foreach ($query[3] as [$name, $callUse]) {
            $names[] = $name;

            $scoped = isset($model['scopes'][$name]) ? self::scopeUse($model['scopes'], $table, $name, []) : null;
            $use = self::merged($use, $scoped ?? self::resolved($callUse, $table));
        }

        $index = self::suggestedIndex($use);

        if ($index === [] || $index === ['id'] || self::isServed($use, $indexes[$table] ?? [])) {
            return null;
        }

        $root = class_basename($query[2]);

        return "{$table}: index (".implode(', ', $index).") for {$root}::query()->".implode('()->', $names).'()';
    }

    /**
     * Gives each model the scopes of its traits it does not declare itself.
     *
     * @param  array<string, array{table: string, traits: list<string>, scopes: array<string, Use>}>  $models
     * @param  array<string, array<string, Use>>  $traitScopes
     * @return array<string, array{table: string, traits: list<string>, scopes: array<string, Use>}>
     */
    private static function withTraitScopes(array $models, array $traitScopes): array
    {
        foreach ($models as $class => $model) {
            foreach ($model['traits'] as $trait) {
                foreach ($traitScopes[$trait] ?? [] as $name => $use) {
                    $models[$class]['scopes'][$name] ??= $use;
                }
            }
        }

        return $models;
    }

    /**
     * The use of a scope with the scopes it calls on the same model, each once.
     *
     * @param  array<string, Use>  $scopes
     * @param  string  $table
     * @param  string  $scope
     * @param  array<string, true>  $seen
     * @return Use
     */
    private static function scopeUse(array $scopes, string $table, string $scope, array $seen): array
    {
        $use = [
            'equal' => [],
            'ranged' => [],
            'scopes' => [],
        ];

        if (! isset($scopes[$scope]) || isset($seen[$scope])) {
            return $use;
        }

        $seen[$scope] = true;

        $local = self::resolved($scopes[$scope], $table);
        $use = self::merged($use, $local);

        foreach ($local['scopes'] as $called) {
            $use = self::merged($use, self::scopeUse($scopes, $table, $called, $seen));
        }

        return $use;
    }

    /**
     * A use with its columns read for a table: a column of another table is dropped, one of this table loses its owner.
     *
     * @param  Use  $use
     * @param  string  $table
     * @return Use
     */
    private static function resolved(array $use, string $table): array
    {
        return [
            'equal' => self::columnsOf($use['equal'], $table),
            'ranged' => self::columnsOf($use['ranged'], $table),
            'scopes' => $use['scopes'],
        ];
    }

    /**
     * @param  list<string>  $columns
     * @param  string  $table
     * @return list<string>
     */
    private static function columnsOf(array $columns, string $table): array
    {
        $kept = [];

        foreach ($columns as $column) {
            if (! str_contains($column, '.')) {
                $kept[] = $column;

                continue;
            }

            [$owner, $name] = explode('.', $column, 2);

            if ($owner === $table) {
                $kept[] = $name;
            }
        }

        return array_values(array_unique($kept));
    }

    /**
     * Two uses together, as the columns of both; the scopes called are not carried on.
     *
     * @param  Use  $first
     * @param  Use  $second
     * @return Use
     */
    private static function merged(array $first, array $second): array
    {
        return [
            'equal' => array_values(array_unique([...$first['equal'], ...$second['equal']])),
            'ranged' => array_values(array_unique([...$first['ranged'], ...$second['ranged']])),
            'scopes' => $first['scopes'],
        ];
    }

    /**
     * The index that serves a use: its equality columns, then its first range or order column.
     *
     * @param  Use  $use
     * @return list<string>
     */
    private static function suggestedIndex(array $use): array
    {
        $ranged = array_values(array_diff($use['ranged'], $use['equal']));

        return array_values(array_filter([...$use['equal'], $ranged[0] ?? null]));
    }

    /**
     * Whether an index serves a use: its first column is one the use matches exactly, or, for a use that matches none,
     * the column it bounds or orders on.
     *
     * @param  Use  $use
     * @param  list<list<string>>  $indexes
     * @return bool
     */
    private static function isServed(array $use, array $indexes): bool
    {
        $leading = $use['equal'] !== [] ? $use['equal'] : array_slice($use['ranged'], 0, 1);

        return array_any($indexes, fn (array $index) => in_array($index[0] ?? '', $leading, true));
    }

    /**
     * The calls of a chain, first to last, each as [name, use].
     *
     * @param  MethodCall  $call
     * @return list<array{0: string, 1: Use}>
     */
    private static function callsOf(MethodCall $call): array
    {
        $calls = [];

        while ($call instanceof MethodCall) {
            $name = $call->name instanceof Node\Identifier ? $call->name->toString() : '';

            $calls[] = [
                $name,
                self::useOfNodes([$call]),
            ];

            $call = $call->var;
        }

        return array_reverse($calls);
    }

    /**
     * The column use of a scope method's body.
     *
     * @param  ClassMethod  $method
     * @return Use
     */
    private static function useOf(ClassMethod $method): array
    {
        return self::useOfNodes($method->stmts ?? []);
    }

    /**
     * The columns the builder calls of the nodes use, as written, and the names of the other calls, which may be
     * scopes.
     *
     * @param  array<array-key, Node>  $nodes
     * @return Use
     */
    private static function useOfNodes(array $nodes): array
    {
        $use = [
            'equal' => [],
            'ranged' => [],
            'scopes' => [],
        ];

        $qualified = [];

        foreach (NodeIndex::findInstanceOf($nodes, Node\Expr\Assign::class) as $assign) {
            $column = self::qualifiedColumnOf($assign->expr);

            if ($column !== null && $assign->var instanceof Node\Expr\Variable && is_string($assign->var->name)) {
                $qualified[$assign->var->name] = $column;
            }
        }

        foreach (NodeIndex::findInstanceOf($nodes, MethodCall::class) as $call) {
            if (! $call->name instanceof Node\Identifier || $call->name->toString() === 'qualifyColumn') {
                continue;
            }

            $use = self::withCall($use, $call, $call->name->toString(), $qualified);
        }

        return [
            'equal' => array_values(array_unique($use['equal'])),
            'ranged' => array_values(array_unique($use['ranged'])),
            'scopes' => $use['scopes'],
        ];
    }

    /**
     * The use with one builder call added.
     *
     * @param  Use  $use
     * @param  MethodCall  $call
     * @param  string  $name
     * @param  array<string, string>  $qualified  the columns of the variables bound to qualifyColumn calls
     * @return Use
     */
    private static function withCall(array $use, MethodCall $call, string $name, array $qualified): array
    {
        $column = self::columnOf($call, $qualified);

        if ($name === 'whereKey' || $name === 'whereKeyNot') {
            $use['equal'][] = 'id';
        } elseif (in_array($name, self::EQUALITY_CALLS, true) && $column !== null) {
            $key = self::comparesARange($call) ? 'ranged' : 'equal';

            $use[$key][] = $column;
        } elseif (in_array($name, self::RANGE_CALLS, true) && $column !== null) {
            $use['ranged'][] = $column;
        } elseif (array_key_exists($name, self::ORDER_CALLS)) {
            $ordered = $column ?? self::ORDER_CALLS[$name];

            if ($ordered !== null) {
                $use['ranged'][] = $ordered;
            }
        } else {
            $use['scopes'][] = $name;
        }

        return $use;
    }

    /**
     * The column a qualifyColumn('column') call names, or null for any other expression.
     */
    private static function qualifiedColumnOf(Node|null $expression = null): string|null
    {
        $isQualified = $expression instanceof MethodCall
            && $expression->name instanceof Node\Identifier
            && $expression->name->toString() === 'qualifyColumn';

        $column = $isQualified ? ($expression->getArgs()[0]->value ?? null) : null;

        if ($column instanceof Node\Scalar\String_) {
            return $column->value;
        }

        return null;
    }

    /**
     * The literal column a call names first, as written ("table.column" keeps its owner), or null when it names none; a
     * variable bound to a qualifyColumn call names that column.
     *
     * @param  MethodCall  $call
     * @param  array<string, string>  $qualified
     * @return string|null
     */
    private static function columnOf(MethodCall $call, array $qualified): string|null
    {
        // A first-class callable, such as ->where(...), names no column.
        if ($call->isFirstClassCallable()) {
            return null;
        }

        $first = $call->getArgs()[0]->value ?? null;

        if ($first instanceof Node\Expr\Variable && is_string($first->name) && isset($qualified[$first->name])) {
            return $qualified[$first->name];
        }

        $named = self::qualifiedColumnOf($first);

        if ($named !== null) {
            return $named;
        }

        if ($first instanceof Node\Scalar\String_) {
            return $first->value;
        }

        return null;
    }

    /**
     * Whether a where call compares its column with an operator other than equality.
     */
    private static function comparesARange(MethodCall $call): bool
    {
        $operator = $call->getArgs()[1]->value ?? null;

        return count($call->getArgs()) === 3
            && $operator instanceof Node\Scalar\String_
            && ! in_array(strtolower($operator->value), self::EQUAL_OPERATORS, true);
    }

    /**
     * The table a model reads: its #[Table] attribute, its $table property, or its class name in plural snake case.
     */
    private static function tableOf(Class_ $class): string
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $argument = $attribute->args[0]->value ?? null;

                if ($attribute->name->getLast() === 'Table' && $argument instanceof Node\Scalar\String_) {
                    return $argument->value;
                }
            }
        }

        foreach ($class->getProperties() as $property) {
            $default = $property->props[0]->default;

            if ($property->props[0]->name->toString() === 'table' && $default instanceof Node\Scalar\String_) {
                return $default->value;
            }
        }

        return Str::snake(Str::pluralStudly($class->name->toString()));
    }

    /**
     * The traits a class uses.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function traitsOf(Class_ $class): array
    {
        $traits = [];

        foreach ($class->getTraitUses() as $use) {
            foreach ($use->traits as $name) {
                $traits[] = $name->toString();
            }
        }

        return $traits;
    }

    /**
     * Whether a method is a query scope.
     */
    private static function isScope(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Scope') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The model at the root of a query chain, as Model::query(), self::query() or static::query() names it.
     */
    private static function rootModelOf(MethodCall $call, string $sameClass): string|null
    {
        $root = $call;

        while ($root instanceof MethodCall) {
            $root = $root->var;
        }

        if (! $root instanceof StaticCall || ! $root->class instanceof Node\Name || ! $root->name instanceof Node\Identifier) {
            return null;
        }

        if ($root->name->toString() !== 'query') {
            return null;
        }

        $class = $root->class->toString();

        if (in_array($class, ['self', 'static'], true)) {
            return $sameClass;
        }

        return ltrim($class, '\\');
    }

    /**
     * The column of one SQL index part, without its direction or quotes.
     */
    private static function sqlColumn(string $segment): string
    {
        return trim(explode(' ', trim($segment))[0], '"');
    }

    /**
     * The columns of an index one blueprint call declares: index, unique or primary over a list or a column, a column
     * made an index, unique or primary key, a morph pair, or an id; none for any other call.
     *
     * @param  MethodCall  $call
     * @param  string  $name
     * @return list<string>
     */
    private static function declaredIndexOf(MethodCall $call, string $name): array
    {
        $first = $call->getArgs()[0]->value ?? null;
        $isIndex = in_array($name, self::INDEX_CALLS, true);

        if ($isIndex && $first instanceof Node\Expr\Array_) {
            return self::stringItems($first);
        }

        if ($isIndex && $first instanceof Node\Scalar\String_ && $call->var instanceof Node\Expr\Variable) {
            return [
                $first->value,
            ];
        }

        if ($isIndex && $call->var instanceof MethodCall) {
            return self::columnOfIndexedColumn($call->var);
        }

        if (in_array($name, self::MORPH_CALLS, true) && $first instanceof Node\Scalar\String_) {
            return [
                "{$first->value}_type",
                "{$first->value}_id",
            ];
        }

        if ($name === 'id' && $call->var instanceof Node\Expr\Variable) {
            return [
                'id',
            ];
        }

        return [];
    }

    /**
     * The string items of an array literal.
     *
     * @param  Node\Expr\Array_  $array
     * @return list<string>
     */
    private static function stringItems(Node\Expr\Array_ $array): array
    {
        $items = [];

        foreach ($array->items as $item) {
            if ($item->value instanceof Node\Scalar\String_) {
                $items[] = $item->value->value;
            }
        }

        return $items;
    }

    /**
     * The column a column definition chain names first, such as 'owner_id' in $table->string('owner_id')->index().
     *
     * @param  MethodCall  $column
     * @return list<string>
     */
    private static function columnOfIndexedColumn(MethodCall $column): array
    {
        while ($column instanceof MethodCall && ! $column->var instanceof Node\Expr\Variable) {
            $column = $column->var;
        }

        $named = $column instanceof MethodCall ? ($column->getArgs()[0]->value ?? null) : null;

        if ($named instanceof Node\Scalar\String_) {
            return [
                $named->value,
            ];
        }

        return [];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('a query no index serves gets its index and a served one is left out', ['tests/Fixtures/ScopeIndexes'], [
                        [
                            'model',
                            'Tests\Fixtures\ScopeIndexes\Package',
                            'packages',
                            [],
                            [
                                'ofCarrier' => [
                                    'equal' => [
                                        'carrier_id',
                                    ],
                                    'ranged' => [],
                                    'scopes' => [],
                                ],
                                'ofOwner' => [
                                    'equal' => [
                                        'owner_id',
                                    ],
                                    'ranged' => [],
                                    'scopes' => [],
                                ],
                                'undelivered' => [
                                    'equal' => [
                                        'delivered_at',
                                    ],
                                    'ranged' => [],
                                    'scopes' => [],
                                ],
                                'newestFirst' => [
                                    'equal' => [],
                                    'ranged' => [
                                        'created_at',
                                    ],
                                    'scopes' => [],
                                ],
                            ],
                        ],
                        [
                            'query',
                            19,
                            'Tests\Fixtures\ScopeIndexes\Package',
                            [
                                [
                                    'ofCarrier',
                                    [
                                        'equal' => [],
                                        'ranged' => [],
                                        'scopes' => [
                                            'ofCarrier',
                                        ],
                                    ],
                                ],
                                [
                                    'undelivered',
                                    [
                                        'equal' => [],
                                        'ranged' => [],
                                        'scopes' => [
                                            'undelivered',
                                            'ofCarrier',
                                        ],
                                    ],
                                ],
                                [
                                    'newestFirst',
                                    [
                                        'equal' => [],
                                        'ranged' => [],
                                        'scopes' => [
                                            'newestFirst',
                                            'undelivered',
                                            'ofCarrier',
                                        ],
                                    ],
                                ],
                                [
                                    'get',
                                    [
                                        'equal' => [],
                                        'ranged' => [],
                                        'scopes' => [
                                            'get',
                                            'newestFirst',
                                            'undelivered',
                                            'ofCarrier',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        [
                            'query',
                            27,
                            'Tests\Fixtures\ScopeIndexes\Package',
                            [
                                [
                                    'ofOwner',
                                    [
                                        'equal' => [],
                                        'ranged' => [],
                                        'scopes' => [
                                            'ofOwner',
                                        ],
                                    ],
                                ],
                                [
                                    'newestFirst',
                                    [
                                        'equal' => [],
                                        'ranged' => [],
                                        'scopes' => [
                                            'newestFirst',
                                            'ofOwner',
                                        ],
                                    ],
                                ],
                                [
                                    'get',
                                    [
                                        'equal' => [],
                                        'ranged' => [],
                                        'scopes' => [
                                            'get',
                                            'newestFirst',
                                            'ofOwner',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        [
                            'index',
                            'packages',
                            [
                                'id',
                            ],
                        ],
                        [
                            'index',
                            'packages',
                            [
                                'owner_id',
                            ],
                        ],
                    ]),
                ];
            }
        };
    }
}
