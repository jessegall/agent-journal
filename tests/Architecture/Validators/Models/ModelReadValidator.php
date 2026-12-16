<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\RelationReadMover;

/**
 * A model that reads records in a method of its own. It declares which records belong to it as relations, also a part of
 * them and one that takes values, and the generated relation API reads them; a record of the model itself is found by its
 * scopes where it is needed. Each fault is "place<TAB>method() reads what".
 *
 * @extends CodeValidator<string>
 */
final readonly class ModelReadValidator extends CodeValidator
{
    /**
     * The model bases.
     */
    private const array MODEL_BASES = [
        'App\Engine\Domains\RootModel',
        'App\Engine\Domains\ChildModel',
    ];

    /**
     * The calls that run a query and give what it found.
     */
    private const array READS = [
        'all',
        'average',
        'avg',
        'chunk',
        'count',
        'cursor',
        'doesntExist',
        'each',
        'exists',
        'find',
        'findMany',
        'findOrFail',
        'first',
        'firstOrFail',
        'get',
        'lazy',
        'max',
        'min',
        'option',
        'paginate',
        'pluck',
        'simplePaginate',
        'sole',
        'sum',
        'value',
    ];

    /**
     * The types a relation method declares it returns.
     */
    private const array RELATION_TYPES = [
        'BelongsTo',
        'BelongsToMany',
        'HasMany',
        'HasManyThrough',
        'HasOne',
        'HasOneThrough',
        'MorphMany',
        'MorphOne',
        'MorphTo',
    ];

    /**
     * The query.
     */
    private const string QUERY = 'query';

    /**
     * What a fault calls the model's own records.
     */
    private const string MODEL_RECORDS = 'its own records';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-read:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! self::isModel($class)) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                foreach (self::readsIn($class, $method) as $read) {
                    $faults[] = "{$file->path}:{$method->getStartLine()}\t{$method->name}() reads {$read}";
                }

                if (self::isRelationTakingOption($class, $method)) {
                    $faults[] = "{$file->path}:{$method->getStartLine()}\t{$method->name}() takes an Option";
                }
            }
        }

        return $faults;
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        return array_merge([], ...array_values($facts));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Declare the records as a relation, with values when it needs them, and read them through the relation API: '
            .'php tools/refactor model-reads relation-api --apply does both. Find a record of the model itself by its '
            .'scopes where it is needed. A relation always gets its values: one that takes an Option is two reads, one without '
            .'the value and one with it.';
    }

    /**
     * What the method reads by itself: the relations, or the model's own records.
     *
     * @param  Class_  $class
     * @param  ClassMethod  $method
     * @return list<string>
     */
    private static function readsIn(Class_ $class, ClassMethod $method): array
    {
        $read = [];

        foreach (self::readCallsIn($method) as $call) {
            $relation = self::relationCallOf($class, $call);
            $isRecordFind = $relation === null && self::isOnModelRecords($call) && ! self::isAssertion($method);
            $source = $relation === null ? self::MODEL_RECORDS : self::nameOf($relation).'()';

            if ($relation !== null || $isRecordFind) {
                $read[] = $source;
            }
        }

        return array_values(array_unique($read));
    }

    /**
     * Whether the class is a model of a domain or of the engine.
     */
    public static function isModel(Class_ $class): bool
    {
        $base = $class->extends === null ? '' : CodebaseTree::resolvedNameOf($class->extends);

        return in_array($base, self::MODEL_BASES, true);
    }

    /**
     * The calls in the method that run a query and give what it found.
     *
     * @param  ClassMethod  $method
     * @return list<MethodCall>
     */
    public static function readCallsIn(ClassMethod $method): array
    {
        $calls = [];

        foreach (NodeIndex::findInstanceOf($method->stmts ?? [], MethodCall::class) as $call) {
            if (in_array(self::nameOf($call), self::READS, true)) {
                $calls[] = $call;
            }
        }

        return $calls;
    }

    /**
     * The call of a relation of the model the read's chain starts at; none for any other chain.
     */
    public static function relationCallOf(Class_ $class, MethodCall $read): MethodCall|null
    {
        $start = $read->var;

        while ($start instanceof MethodCall) {
            if ($start->var instanceof Variable && $start->var->name === 'this') {
                if (self::isRelation($class, self::nameOf($start))) {
                    return $start;
                }

                return null;
            }

            $start = $start->var;
        }

        return null;
    }

    /**
     * Whether the read's chain starts at a query of the model itself.
     */
    private static function isOnModelRecords(MethodCall $read): bool
    {
        $start = $read->var;

        while ($start instanceof MethodCall) {
            $start = $start->var;
        }

        return $start instanceof StaticCall && $start->name instanceof Identifier
            && $start->name->toString() === self::QUERY
            && $start->class instanceof Name && in_array($start->class->toString(), ['self', 'static'], true);
    }

    /**
     * The name of the method called; blank for one worked out while it runs.
     */
    private static function nameOf(MethodCall $call): string
    {
        if ($call->name instanceof Identifier) {
            return $call->name->toString();
        }

        return '';
    }

    /**
     * Whether the method checks a rule of the model that depends on others, such as a name that is taken: private or
     * protected, and named assert...; it may read the model's own records.
     */
    private static function isAssertion(ClassMethod $method): bool
    {
        return ! $method->isPublic() && str_starts_with($method->name->toString(), 'assert');
    }

    /**
     * Whether the method is a relation with a parameter typed Option.
     */
    private static function isRelationTakingOption(Class_ $class, ClassMethod $method): bool
    {
        $isRelation = self::isRelation($class, $method->name->toString());
        $takesOption = array_any($method->params, self::isOptionParameter(...));

        return $isRelation && $takesOption;
    }

    /**
     * Whether the parameter is typed Option.
     */
    private static function isOptionParameter(Param $parameter): bool
    {
        return $parameter->type instanceof Name && $parameter->type->getLast() === 'Option';
    }

    /**
     * Whether the class declares a relation of the name.
     */
    private static function isRelation(Class_ $class, string $name): bool
    {
        $type = $class->getMethod($name)?->returnType;

        return $type instanceof Name && in_array($type->getLast(), self::RELATION_TYPES, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new RelationReadMover();
    }

    // ----------[ Tests ]----------

    /**
     * A model that reads a relation or its own records is found; one that declares relations or changes them is not.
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
                        'a read in a model, a read of its own records outside a public finder and a relation that takes an Option are found, a relation that takes values, a write and a read in a private assert method are not',
                        [
                            'tests/Fixtures/ModelReads',
                        ],
                        [
                            "tests/Fixtures/ModelReads/Shelf.php:25\tlentBooks() reads books()",
                            "tests/Fixtures/ModelReads/Shelf.php:30\thasBook() reads books()",
                            "tests/Fixtures/ModelReads/Shelf.php:35\tnamed() reads its own records",
                            "tests/Fixtures/ModelReads/Shelf.php:50\tbooksSince() takes an Option",
                            "tests/Fixtures/ModelReads/Shelf.php:60\tnextNumber() reads its own records",
                        ],
                        leftAfterTool: [
                            "tests/Fixtures/ModelReads/Shelf.php:38\tnamed() reads its own records",
                            "tests/Fixtures/ModelReads/Shelf.php:53\tbooksSince() takes an Option",
                            "tests/Fixtures/ModelReads/Shelf.php:63\tnextNumber() reads its own records",
                        ],
                    ),
                ];
            }
        };
    }
}
