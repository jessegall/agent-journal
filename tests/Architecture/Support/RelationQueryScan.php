<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * What a file says about relations: "relation:name" for each relation method a model declares, and "query:name" for
 * each call outside a model that builds on the result of a call without arguments, such as $note->lines()->where().
 * A model's file and a relation trait written by php tools/refactor relation-traits may query their relations.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class RelationQueryScan extends ArchitectureValidator
{
    private const array RELATION_TYPES = [
        'BelongsTo', 'BelongsToMany', 'HasMany', 'HasOne', 'HasManyThrough', 'HasOneThrough',
        'MorphTo', 'MorphMany', 'MorphOne', 'MorphToMany', 'MorphedByMany',
    ];

    /**
     * The calls that build or run a query on what a relation call gives.
     */
    private const string QUERY_CALL = '/^(where\w*|orWhere\w*|find\w*|first\w*|get|sole|exists|doesntExist|count|sum|max|min|avg|value|pluck|select|latest|oldest|orderBy\w*|limit|take|skip|with\w*|has\w*|create\w*|update\w*|delete|insert\w*|save\w*|lock\w*|locked|cursor|chunk\w*|each\w*|paginate|keys)$/';

    public function key(): string
    {
        return 'relation-queries-2';
    }

    public function collect(ParsedFile $file): array
    {
        $facts = str_contains($file->path, '/Models/') ? self::relationsIn($file) : self::queriesIn($file);
        sort($facts);

        return array_values(array_unique($facts));
    }

    /**
     * @return list<string>
     */
    private static function relationsIn(ParsedFile $file): array
    {
        $relations = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach ($class->getMethods() as $method) {
                $type = $method->returnType;

                if ($method->params === [] && $type instanceof Name && in_array($type->getLast(), self::RELATION_TYPES, true)) {
                    $relations[] = 'relation:'.$method->name->toString();
                }
            }
        }

        return $relations;
    }

    /**
     * @return list<string>
     */
    private static function queriesIn(ParsedFile $file): array
    {
        $queries = [];
        $calls = NodeIndex::find(
            $file->statements,
            static fn ($node) => $node instanceof MethodCall || $node instanceof NullsafeMethodCall,
        );

        foreach ($calls as $call) {
            if (! $call instanceof MethodCall && ! $call instanceof NullsafeMethodCall) {
                continue;
            }

            $inner = $call->var;
            $isBareCall = ($inner instanceof MethodCall || $inner instanceof NullsafeMethodCall) && $inner->args === [];

            $isQuery = $call->name instanceof Identifier && self::regexMatch(self::QUERY_CALL, $call->name->toString()) === 1;

            if ($isBareCall && $isQuery && $inner->name instanceof Identifier) {
                $queries[] = 'query:'.$inner->name->toString();
            }
        }

        return $queries;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('no class queries a relation outside its model', ['tests/Fixtures/RelationQueries'], ['relation:lines', 'query:lines']), new FixtureCase('a query on a relation outside its model is found and the query inside the model is not', ['tests/Fixtures/RelationQueries/Readers/NoteReader.php', 'tests/Fixtures/RelationQueries'], ['query:lines', 'relation:lines'])];
    }
}
