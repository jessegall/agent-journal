<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Domains\RootModel;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A record's id written into the id column of a model that links that record, by the model itself, in place of the
 * protected setter the relation gives (set<Link>, or setActor of BelongsToOneActor). Each fault is "path:line<TAB>Model::column is written by hand: use
 * setter".
 *
 * @phpstan-type Fact array{
 *     type: 'model'|'write',
 *     class: string,
 *     links: array<string, string>,
 *     column: string,
 *     location: string,
 * }
 *
 * @extends CodeValidator<Fact>
 */
final readonly class LinkSetterValidator extends CodeValidator
{
    /**
     * The model bases whose relations the relation API gives setters.
     */
    private const array GENERATED_BASES = [
        RootModel::class,
        ChildModel::class,
    ];

    /**
     * The relation of a child to its root, which gets no setter.
     */
    private const string ROOT_RELATION = 'root';

    /**
     * The method of a record that gives its id, beside its id property.
     */
    private const string KEY_METHOD = 'getKey';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'link-setters:1';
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
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach (self::handWritesOf(array_merge([], ...array_values($facts))) as [$write, $setter]) {
            $faults[] = "{$write['location']}\t{$write['class']}::{$write['column']} is written by hand: use {$setter}";
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A model links a record through the setter its relation gives, never by writing the record\'s id into the '
            .'column: $mark->setInbox($inbox), or assignInbox($inbox) where a save follows. Rewrite them with '
            .'php tools/refactor link-setters --apply';
    }

    /**
     * The facts of one file: each model with the setter of every id column it links, and each record id written into
     * an id column of a model the method made or is.
     *
     * @param  array<Node>  $statements
     * @param  string  $path
     * @return list<Fact>
     */
    public static function factsOf(array $statements, string $path): array
    {
        $relative = ltrim(substr($path, strlen(base_path())), '/');
        $facts = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if ($name === '') {
                continue;
            }

            $facts[] = [
                'type' => 'model',
                'class' => $name,
                'links' => self::settersOf($class, $name),
                'column' => '',
                'location' => '',
            ];

            foreach ($class->getMethods() as $method) {
                foreach (self::writesIn($method, $name) as [$assign, $target]) {
                    $facts[] = [
                        'type' => 'write',
                        'class' => $target,
                        'links' => [],
                        'column' => self::columnOf($assign),
                        'location' => "{$relative}:{$assign->getStartLine()}",
                    ];
                }
            }
        }

        return $facts;
    }

    /**
     * Each write into a column a setter covers, with that setter.
     *
     * @param  list<Fact>  $facts
     * @return list<array{Fact, string}>
     */
    public static function handWritesOf(array $facts): array
    {
        $setters = [];
        $writes = [];

        foreach ($facts as $fact) {
            if ($fact['type'] === 'model') {
                $setters[$fact['class']] = $fact['links'];
            } else {
                $writes[] = $fact;
            }
        }

        $found = [];

        foreach ($writes as $write) {
            $setter = $setters[$write['class']][$write['column']] ?? null;

            if ($setter !== null) {
                $found[] = [
                    $write,
                    $setter,
                ];
            }
        }

        return $found;
    }

    /**
     * Each record id written into an id column of $this or of a local the method made with new, with the class of
     * that model.
     *
     * @param  ClassMethod  $method
     * @param  string  $class
     * @return list<array{Assign, string}>
     */
    public static function writesIn(ClassMethod $method, string $class): array
    {
        $made = self::madeLocalsOf($method, $class);
        $writes = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            $target = self::targetOf($assign, $class, $made);

            if ($target === $class && self::isRecordId($assign->expr)) {
                $writes[] = [
                    $assign,
                    $target,
                ];
            }
        }

        return $writes;
    }

    /**
     * The column the assignment writes.
     */
    public static function columnOf(Assign $assign): string
    {
        $property = $assign->var instanceof PropertyFetch ? $assign->var->name : null;

        if ($property instanceof Identifier) {
            return $property->toString();
        }

        return '';
    }

    /**
     * The short name of the model a child's root() links to; empty when it names none.
     */
    private static function rootModelOf(Class_ $class): string
    {
        $root = $class->getMethod(self::ROOT_RELATION);
        $makers = $root === null ? [] : NodeIndex::findInstanceOf($root->stmts ?? [], ClassConstFetch::class);
        $first = $makers[0] ?? null;

        if ($first instanceof ClassConstFetch && $first->class instanceof Name) {
            return $first->class->getLast();
        }

        return '';
    }

    /**
     * The setter of each id column the model links, by the column: set<Link> for each belongsTo, set<Model> for a
     * child's root, and setActor for its actor; none for a model whose relations get no setters.
     *
     * @param  Class_  $class
     * @param  string  $name
     * @return array<string, string>
     */
    private static function settersOf(Class_ $class, string $name): array
    {
        $isGenerated = array_any(self::GENERATED_BASES, ParsedFile::extendsType($name, ?));
        $setters = [];

        foreach (IdRelationValidator::linksOf($class) as $column => $relation) {
            $isActor = $column === IdRelationValidator::ACTOR_COLUMN && IdRelationValidator::usesActorTrait($class);
            $hasSetter = $isActor || $isGenerated;
            $record = $relation === self::ROOT_RELATION ? self::rootModelOf($class) : Str::studly($relation);

            if ($hasSetter && $record !== '') {
                $setters[$column] = 'set'.$record;
            }
        }

        return $setters;
    }

    /**
     * The class of each local the method makes with new, by its name.
     *
     * @param  ClassMethod  $method
     * @param  string  $class
     * @return array<string, string>
     */
    private static function madeLocalsOf(ClassMethod $method, string $class): array
    {
        $made = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
            $isMade = $assign->var instanceof Variable && is_string($assign->var->name) && $assign->expr instanceof New_;

            if ($isMade && $assign->expr->class instanceof Name) {
                $named = $assign->expr->class->toString();

                $made[$assign->var->name] = in_array(strtolower($named), ['self', 'static'], true) ? $class : $named;
            }
        }

        return $made;
    }

    /**
     * The class of the model an assignment writes an id column of: $this, or a local the method made with new.
     *
     * @param  Assign  $assign
     * @param  string  $class
     * @param  array<string, string>  $made
     * @return string|null
     */
    private static function targetOf(Assign $assign, string $class, array $made): string|null
    {
        $fetch = $assign->var;

        if (! $fetch instanceof PropertyFetch || ! $fetch->var instanceof Variable || ! str_ends_with(self::columnOf($assign), '_id')) {
            return null;
        }

        $owner = $fetch->var->name;

        if ($owner === 'this') {
            return $class;
        }

        if (is_string($owner)) {
            return $made[$owner] ?? null;
        }

        return null;
    }

    /**
     * Whether the value is a record's id: its id property or its getKey().
     */
    private static function isRecordId(Node $value): bool
    {
        $isIdProperty = $value instanceof PropertyFetch && $value->var instanceof Variable && $value->name instanceof Identifier
            && $value->name->toString() === 'id';

        $isKeyCall = $value instanceof MethodCall && $value->var instanceof Variable && $value->name instanceof Identifier
            && $value->name->toString() === self::KEY_METHOD && $value->getArgs() === [];

        return $isIdProperty || $isKeyCall || self::optionIdCallOf($value) !== null;
    }

    /**
     * The id read out of an Option of a record, \$record->map(self::idOf(...))->getOrElse(null): the map call, whose
     * variable is the Option and whose argument names the method that reads the id; none for any other value.
     */
    public static function optionIdCallOf(Node $value): MethodCall|null
    {
        $isEmptyFallback = $value instanceof MethodCall && self::isNamed($value, 'getOrElse')
            && ($value->getArgs()[0]->value ?? null) instanceof ConstFetch
            && $value->getArgs()[0]->value->name->toLowerString() === 'null';

        $map = $isEmptyFallback ? $value->var : null;
        $reader = $map instanceof MethodCall && self::isNamed($map, 'map') ? ($map->getArgs()[0]->value ?? null) : null;
        $isMethodReference = $reader instanceof CallLike && $reader->isPartialFunctionApplication();

        if ($isMethodReference) {
            return $map;
        }

        return null;
    }

    /**
     * Whether the call is of the method of that name.
     */
    private static function isNamed(MethodCall $call, string $name): bool
    {
        return $call->name instanceof Identifier && $call->name->toString() === $name;
    }

    // ----------[ Tests ]----------

    /**
     * No model writes a linked record's id by hand.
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
                        'ids of records written into linked columns of $this or a made model are found; a plain id, an unlinked column and a model of the engine are not',
                        [
                            'tests/Fixtures/LinkSetterValidator',
                        ],
                        [
                            "tests/Fixtures/LinkSetterValidator/Models/Lamp.php:39\tTests\\Fixtures\\LinkSetterValidator\\Models\\Lamp::room_id is written by hand: use setRoom",
                            "tests/Fixtures/LinkSetterValidator/Models/Lamp.php:40\tTests\\Fixtures\\LinkSetterValidator\\Models\\Lamp::actor_id is written by hand: use setActor",
                            "tests/Fixtures/LinkSetterValidator/Models/Lamp.php:53\tTests\\Fixtures\\LinkSetterValidator\\Models\\Lamp::room_id is written by hand: use setRoom",
                        ],
                    ),
                ];
            }
        };
    }
}
