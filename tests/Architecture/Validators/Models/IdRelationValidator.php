<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model that holds the id of a record without declaring its relation to it (BelongsToOneActor for an actor_id).
 * Each fault is "path:line<TAB>Model holds column, the id of Record, without its relation".
 *
 * @phpstan-type Fact array{
 *     type: 'model'|'constraint',
 *     class: string,
 *     table: string,
 *     columns: list<string>,
 *     keys: list<string>,
 *     location: string,
 * }
 * @phpstan-type MissingRelation array{location: string, class: string, column: string, record: string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class IdRelationValidator extends CodeValidator
{
    /**
     * The column of the actor a row belongs to.
     */
    public const string ACTOR_COLUMN = 'actor_id';

    /**
     * The relation BelongsToOneActor gives a model for its actor_id.
     */
    public const string ACTOR_RELATION = 'actor';

    /**
     * The model of an actor, the record an actor_id holds.
     */
    private const string ACTOR_RECORD = 'App\Engine\Actors\Models\Actor';

    /**
     * A column a model's generated doc comment declares, holding an id.
     */
    private const string ID_PROPERTY = '/@property(?:-read)?\s+\S+\s+\$([a-z][a-z0-9_]*_id)\b/';

    /**
     * The Schema methods whose closure declares the columns of the table their first argument names.
     */
    private const array SCHEMA_METHODS = ['create', 'table'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'id-relations:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return self::factsOf($file->statements, $file->path);
    }

    /**
     * The facts of one file: each model with its id columns and the columns its relations cover, and each id column a
     * migration constrains to a table.
     *
     * @param  array<Node>  $statements
     * @param  string  $path
     * @return list<Fact>
     */
    public static function factsOf(array $statements, string $path): array
    {
        $relative = ltrim(substr($path, strlen(base_path())), '/');

        if (str_contains($path, '/database/migrations/')) {
            return self::constraintFactsOf($statements, $relative);
        }

        if (! str_contains($path, '/Models/')) {
            return [];
        }

        $facts = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if ($name !== '' && ! $class->isAbstract() && ParsedFile::extendsType($name, Model::class)) {
                $facts[] = self::modelFactOf($class, $name, "{$relative}:{$class->getStartLine()}");
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach (self::missingRelationsOf(array_merge([], ...array_values($facts))) as $missing) {
            $record = class_basename($missing['record']);

            $faults[] = "{$missing['location']}\t{$missing['class']} holds {$missing['column']}, the id of {$record}, without its relation";
        }

        sort($faults);

        return $faults;
    }

    /**
     * Each id column a model holds without its relation, with the class of the record it holds.
     *
     * @param  list<Fact>  $facts
     * @return list<MissingRelation>
     */
    public static function missingRelationsOf(array $facts): array
    {
        $models = [];
        $constraints = [];

        foreach ($facts as $fact) {
            match ($fact['type']) {
                'model' => $models[] = $fact,
                'constraint' => $constraints["{$fact['table']}.{$fact['columns'][0]}"] = $fact['keys'][0],
            };
        }

        $classesByTable = array_column($models, 'class', 'table');
        $classesByName = [];

        foreach ($models as $model) {
            $classesByName[class_basename($model['class'])][] = $model['class'];
        }

        $missing = [];

        foreach ($models as $model) {
            foreach ($model['columns'] as $column) {
                $record = self::recordOf($column, $model['table'], $constraints, $classesByTable, $classesByName);

                if ($record !== '' && ! in_array($column, $model['keys'], true)) {
                    $missing[] = [
                        'location' => $model['location'],
                        'class' => $model['class'],
                        'column' => $column,
                        'record' => $record,
                    ];
                }
            }
        }

        return $missing;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A model that holds the id of a record declares its relation to it (a belongsTo, or BelongsToOneActor for '
            .'actor_id), so the generated relation API reads and sets it. A record of a domain the model may not hold '
            .'is untangled by hand: turn the link around, a plain refactor, or an abstraction. Write the missing '
            .'relations with php tools/refactor id-relations --apply';
    }

    /**
     * The fact of a model: its table, the id columns its doc comment declares and the columns its relations cover.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @param  string  $location
     * @return Fact
     */
    private static function modelFactOf(Class_ $class, string $name, string $location): array
    {
        $document = $class->getDocComment()?->getText() ?? '';

        self::regexMatchAll(self::ID_PROPERTY, $document, $found);

        return [
            'type' => 'model',
            'class' => $name,
            'table' => self::tableOf($class),
            'columns' => array_values(array_unique($found[1])),
            'keys' => self::coveredColumnsOf($class),
            'location' => $location,
        ];
    }

    /**
     * The table of the model: its $table, or the plural of its name in snake case.
     */
    private static function tableOf(Class_ $class): string
    {
        foreach ($class->getProperties() as $property) {
            $declared = $property->props[0];

            if ($declared->name->toString() === 'table' && $declared->default instanceof String_) {
                return $declared->default->value;
            }
        }

        $short = $class->name?->toString() ?? '';

        return Str::snake(Str::pluralStudly($short));
    }

    /**
     * The id columns the model's relations hold: the foreign key of each belongsTo, and actor_id when it uses
     * BelongsToOneActor.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function coveredColumnsOf(Class_ $class): array
    {
        return array_keys(self::linksOf($class));
    }

    /**
     * The relation that holds each id column of the model, by the column: the belongsTo whose foreign key it is, and
     * actor for the actor_id of a model that uses BelongsToOneActor.
     *
     * @param  Class_  $class
     * @return array<string, string>
     */
    public static function linksOf(Class_ $class): array
    {
        $links = [];

        foreach ($class->getMethods() as $method) {
            foreach (NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class) as $call) {
                if ($call->name instanceof Identifier && $call->name->toString() === 'belongsTo') {
                    $links[self::foreignKeyOf($call, $method)] = $method->name->toString();
                }
            }
        }

        if (self::usesActorTrait($class)) {
            $links[self::ACTOR_COLUMN] = self::ACTOR_RELATION;
        }

        return $links;
    }

    /**
     * The column a belongsTo call holds: its second argument, or the relation's name in snake case with _id.
     */
    private static function foreignKeyOf(MethodCall $call, ClassMethod $method): string
    {
        $key = $call->isPartialFunctionApplication() ? null : ($call->getArgs()[1] ?? null);

        if ($key instanceof Arg && $key->value instanceof String_) {
            return $key->value->value;
        }

        $relation = Str::snake($method->name->toString());

        return "{$relation}_id";
    }

    /**
     * Whether the class uses BelongsToOneActor, itself or through another trait, by the name its import resolves to
     * where the tree keeps one.
     */
    public static function usesActorTrait(Class_ $class): bool
    {
        foreach ($class->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                $resolved = $trait->getAttribute('resolvedName');
                $name = $resolved instanceof Name ? $resolved->toString() : $trait->toString();

                if ($name === BelongsToOneActor::class || self::holdsActorTrait($name)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the trait uses BelongsToOneActor, as one that hands a record to another actor does.
     */
    private static function holdsActorTrait(string $trait): bool
    {
        return trait_exists($trait) && Reflector::of($trait)->uses(BelongsToOneActor::class);
    }

    /**
     * The class of the record the column holds: an actor, the model of the table a migration constrains it to, or the
     * one model its last words name; empty when it holds no record of a model.
     *
     * @param  string  $column
     * @param  string  $table
     * @param  array<string, string>  $constraints
     * @param  array<string, string>  $classesByTable
     * @param  array<string, list<string>>  $classesByName
     * @return string
     */
    private static function recordOf(
        string $column,
        string $table,
        array $constraints,
        array $classesByTable,
        array $classesByName,
    ): string {
        if ($column === self::ACTOR_COLUMN) {
            return self::ACTOR_RECORD;
        }

        $constrainedTable = $constraints["{$table}.{$column}"] ?? '';

        return $classesByTable[$constrainedTable] ?? self::recordNamedBy($column, $classesByName);
    }

    /**
     * The one model the column's last words name, such as Message for replies_to_message_id; empty when none or more
     * than one model has that name.
     *
     * @param  string  $column
     * @param  array<string, list<string>>  $classesByName
     * @return string
     */
    private static function recordNamedBy(string $column, array $classesByName): string
    {
        $words = explode('_', Str::beforeLast($column, '_id'));

        foreach (array_keys($words) as $start) {
            $name = Str::studly(implode('_', array_slice($words, $start)));
            $classes = $classesByName[$name] ?? [];

            if (count($classes) === 1) {
                return $classes[0];
            }
        }

        return '';
    }

    /**
     * The facts of the id columns a migration constrains to a table: [owning table, column, constrained table].
     *
     * @param  array<Node>  $statements
     * @param  string  $relative
     * @return list<Fact>
     */
    private static function constraintFactsOf(array $statements, string $relative): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($statements, StaticCall::class) as $schema) {
            $table = self::schemaTableOf($schema);
            $closure = $schema->isPartialFunctionApplication() ? null : ($schema->getArgs()[1]->value ?? null);

            if ($table === '' || ! $closure instanceof Closure) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($closure->stmts, MethodCall::class) as $call) {
                $constrained = self::constrainedColumnOf($call);

                if ($constrained !== []) {
                    $facts[] = [
                        'type' => 'constraint',
                        'class' => '',
                        'table' => $table,
                        'columns' => [$constrained[0]],
                        'keys' => [$constrained[1]],
                        'location' => "{$relative}:{$call->getStartLine()}",
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * The table a Schema::create or Schema::table call names, empty for any other call.
     */
    private static function schemaTableOf(StaticCall $call): string
    {
        $isSchema = $call->name instanceof Identifier && in_array($call->name->toString(), self::SCHEMA_METHODS, true);
        $first = $call->isPartialFunctionApplication() ? null : ($call->getArgs()[0] ?? null);

        if ($isSchema && $first instanceof Arg && $first->value instanceof String_) {
            return $first->value->value;
        }

        return '';
    }

    /**
     * [column, table] of a ->constrained('table') or ->references(...)->on('table') chain, empty for any other call.
     *
     * @param  MethodCall  $call
     * @return list<string>
     */
    private static function constrainedColumnOf(MethodCall $call): array
    {
        $method = $call->name instanceof Identifier ? $call->name->toString() : '';
        $table = $call->isPartialFunctionApplication() ? null : ($call->getArgs()[0] ?? null);

        if (! in_array($method, [
            'constrained',
            'on',
        ], true) || ! $table instanceof Arg || ! $table->value instanceof String_) {
            return [];
        }

        $column = self::firstColumnOf($call->var);

        if ($column === '') {
            return [];
        }

        return [$column, $table->value->value];
    }

    /**
     * The column the chain starts with: the first string argument of the call on $table at its start.
     */
    private static function firstColumnOf(mixed $expression): string
    {
        while ($expression instanceof MethodCall) {
            $first = $expression->isPartialFunctionApplication() ? null : ($expression->getArgs()[0] ?? null);
            $isStart = ! $expression->var instanceof MethodCall;

            if ($isStart && $first instanceof Arg && $first->value instanceof String_) {
                return $first->value->value;
            }

            $expression = $expression->var;
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                $bulb = 'Tests\\Fixtures\\IdRelationValidator\\Models\\Bulb';

                return [
                    new FixtureCase(
                        'an id column without its relation is found, by its constraint or by the model its last words name; an actor held through a trait is not',
                        ['tests/Fixtures/IdRelationValidator'],
                        [
                            "tests/Fixtures/IdRelationValidator/Models/Bulb.php:20\t{$bulb} holds actor_id, the id of Actor, without its relation",
                            "tests/Fixtures/IdRelationValidator/Models/Bulb.php:20\t{$bulb} holds fitting_id, the id of Room, without its relation",
                            "tests/Fixtures/IdRelationValidator/Models/Bulb.php:20\t{$bulb} holds spare_room_id, the id of Room, without its relation",
                        ],
                    ),
                ];
            }
        };
    }
}
