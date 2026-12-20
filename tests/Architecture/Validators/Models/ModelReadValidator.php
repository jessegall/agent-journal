<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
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
    private const array MODEL_BASES = ['App\Engine\Domains\RootModel', 'App\Engine\Domains\ChildModel'];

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
     * The reads that find one record by its key.
     */
    private const array KEY_READS = ['find', 'findOrFail', 'whereKey'];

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
        return 'model-read:5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = self::linkedReadsIn($file);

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
            .'the value and one with it. A linked record is read through its own relation, never found by the id column: '
            .'$book->getWriter(), not Writer::query()->findOrFail($book->writer_id).';
    }

    /**
     * The reads that find a linked record by the id column the record links it with, each with the generated read to use.
     *
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function linkedReadsIn(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $column = self::linkColumnOf($call);

            if ($column !== null && self::queryCallOf($call) !== null) {
                $link = Str::studly(Str::beforeLast($column, '_id'));

                $faults[] = "{$file->path}:{$call->getStartLine()}\tfinds a record by {$column}: read it with get{$link}()";
            }
        }

        return $faults;
    }

    /**
     * The id column of a record the call finds one record by; none for any other call.
     */
    private static function linkColumnOf(MethodCall $call): string|null
    {
        $argument = $call->args[0] ?? null;

        if (! in_array(self::nameOf($call), self::KEY_READS, true) || ! $argument instanceof Arg) {
            return null;
        }

        $value = $argument->value;

        if (! $value instanceof PropertyFetch || ! $value->name instanceof Identifier) {
            return null;
        }

        $column = $value->name->toString();

        if (str_ends_with($column, '_id')) {
            return $column;
        }

        return null;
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
            $isRecordFind = $relation === null && self::isOnModelRecords($call) && self::isFinder($method, $call);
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
        $class = self::queryCallOf($read)?->class;

        return $class instanceof Name && in_array($class->toString(), ['self', 'static'], true);
    }

    /**
     * The call that opens the query the read's chain starts at; none for any other chain.
     */
    private static function queryCallOf(MethodCall $read): StaticCall|null
    {
        $start = $read->var;

        while ($start instanceof MethodCall) {
            $start = $start->var;
        }

        $isQuery = $start instanceof StaticCall && $start->name instanceof Identifier
            && $start->name->toString() === self::QUERY;

        if ($isQuery) {
            return $start;
        }

        return null;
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
     * Whether a public method gives back what the read found. A method that creates or changes a record, or checks a rule,
     * reads the model's own records as it needs them.
     */
    private static function isFinder(ClassMethod $method, MethodCall $read): bool
    {
        $outer = $read->getAttribute('parent');

        while ($outer instanceof MethodCall) {
            $outer = $outer->getAttribute('parent');
        }

        return $method->isPublic() && $outer instanceof Return_;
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
                        'a read of a relation in a model, a public finder of its own records and a relation that takes an Option are found; a relation that takes values, a write and a change or an assert that reads the model\'s own records are not; a linked record found by its id column is found, also under a lock',
                        ['tests/Fixtures/ModelReads'],
                        [
                            "tests/Fixtures/ModelReads/BookWriterReader.php:18\tfinds a record by writer_id: read it with getWriter()",
                            "tests/Fixtures/ModelReads/BookWriterReader.php:27\tfinds a record by writer_id: read it with getWriter()",
                            "tests/Fixtures/ModelReads/Shelf.php:25\tlentBooks() reads books()",
                            "tests/Fixtures/ModelReads/Shelf.php:30\thasBook() reads books()",
                            "tests/Fixtures/ModelReads/Shelf.php:35\tnamed() reads its own records",
                            "tests/Fixtures/ModelReads/Shelf.php:50\tbooksSince() takes an Option",
                        ],
                        leftAfterTool: [
                            "tests/Fixtures/ModelReads/BookWriterReader.php:18\tfinds a record by writer_id: read it with getWriter()",
                            "tests/Fixtures/ModelReads/BookWriterReader.php:27\tfinds a record by writer_id: read it with getWriter()",
                            "tests/Fixtures/ModelReads/Shelf.php:38\tnamed() reads its own records",
                            "tests/Fixtures/ModelReads/Shelf.php:53\tbooksSince() takes an Option",
                        ],
                    ),
                ];
            }
        };
    }
}
