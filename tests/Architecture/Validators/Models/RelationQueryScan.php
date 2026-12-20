<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What a file says about relations: "relation:name" for each relation method a model declares, and "query:name" for
 * each call outside a model that builds on the result of a call without arguments, such as $note->lines()->where().
 * A model's file and a relation trait written by php tools/refactor relation-api may query their relations.
 *
 * @extends CodeValidator<string>
 */
final readonly class RelationQueryScan extends CodeValidator
{
    /**
     * The relation types.
     */
    private const array RELATION_TYPES = [
        'BelongsTo',
        'BelongsToMany',
        'HasMany',
        'HasOne',
        'HasManyThrough',
        'HasOneThrough',
        'MorphTo',
        'MorphMany',
        'MorphOne',
        'MorphToMany',
        'MorphedByMany',
    ];

    /**
     * The calls that build or run a query on what a relation call gives.
     */
    private const string QUERY_CALL = '/^(where\w*|orWhere\w*|find\w*|first\w*|get|sole|exists|doesntExist|count|sum|max|min|avg|value|pluck|select|latest|oldest|orderBy\w*|limit|take|skip|with\w*|has\w*|create\w*|update\w*|delete|insert\w*|save\w*|lock\w*|locked|cursor|chunk\w*|each\w*|paginate|keys)$/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'relation-queries-2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = str_contains($file->path, '/Models/') ? self::relationsIn($file) : self::queriesIn($file);

        sort($facts);

        return array_values(array_unique($facts));
    }

    /**
     * @param  ParsedFile  $file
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
     * @param  ParsedFile  $file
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
            $isRelationOfClass = $isBareCall && $inner->var instanceof Variable && $inner->var->name === 'this';

            $isQuery = $call->name instanceof Identifier && self::regexMatch(self::QUERY_CALL, $call->name->toString()) === 1;

            if ($isBareCall && ! $isRelationOfClass && $isQuery && $inner->name instanceof Identifier) {
                $queries[] = 'query:'.$inner->name->toString();
            }
        }

        return $queries;
    }

    // ----------[ Tests ]----------

    /**
     * Only a model queries its relations: other code reads a loaded relation as a property or calls a method of the model,
     * such as one of its generated relation traits ($chat->getMessage($id)). It fails on every place it finds.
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
                    new FixtureCase('no class queries a relation outside its model', ['tests/Fixtures/RelationQueries'], [
                        'relation:lines',
                        'query:lines',
                    ]),
                    new FixtureCase('a query on a relation outside its model is found and the query inside the model is not', [
                        'tests/Fixtures/RelationQueries/Readers/NoteReader.php',
                        'tests/Fixtures/RelationQueries',
                    ], ['relation:lines', 'query:lines']),
                ];
            }

            /**
             * The fixtures.
             */
            private const string FIXTURES = 'tests/Fixtures/RelationQueries';

            public function test_a_query_on_a_relation_outside_its_model_is_found_and_the_query_inside_the_model_is_not(): void
            {
                $expected = ['tests/Fixtures/RelationQueries/Readers/NoteReader.php: queries the relation lines'];

                $this->assertSame($expected, array_keys(self::findingsIn([base_path(self::FIXTURES)])));
            }

            public function test_no_class_queries_a_relation_outside_its_model(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::findingsIn($folders));
            }

            /**
             * Every finding as "path: queries the relation name".
             *
             * @param  list<string>  $folders
             * @return array<string, int>
             */
            public static function findingsIn(array $folders): array
            {
                $factsByFile = CodeValidatorRegistry::findingsInFolders(RelationQueryScan::class, $folders);
                $relations = self::relationsIn($factsByFile);
                $found = [];

                foreach ($factsByFile as $path => $facts) {
                    foreach ($facts as $fact) {
                        [$type, $name] = explode(':', $fact, 2);

                        if ($type === 'query' && isset($relations[$name])) {
                            $found[self::relativeOf($path).": queries the relation {$name}"] = 1;
                        }
                    }
                }

                ksort($found);

                return $found;
            }

            /**
             * @param  array<string, list<string>>  $factsByFile
             * @return array<string, true>
             */
            private static function relationsIn(array $factsByFile): array
            {
                $relations = [];

                foreach ($factsByFile as $facts) {
                    foreach ($facts as $fact) {
                        if (str_starts_with($fact, 'relation:')) {
                            $relations[substr($fact, strlen('relation:'))] = true;
                        }
                    }
                }

                return $relations;
            }

            /**
             * @param  string  $path
             * @return string
             */
            private static function relativeOf(string $path): string
            {
                $root = base_path().'/';

                if (str_starts_with($path, $root)) {
                    return substr($path, strlen($root));
                }

                return $path;
            }
        };
    }
}
