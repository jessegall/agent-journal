<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Models\IdRelationValidator;
use Tests\Architecture\Validators\Models\LinkSetterValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TreeTypeReader;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Rewrites each record id written by hand into a linked id column to the setter its relation gives: set<Link>, or
 * assign<Link> where a save of the same model follows, which the setter then does. An id read out of an Option of the
 * record hands the setter the Option itself.
 */
final class LinkSetterWriter extends RefactorTool
{
    /**
     * The words of the files the facts come from: every model.
     */
    private const array MENTIONS = [
        '\\Models',
    ];

    /**
     * The start of a setter that links without saving.
     */
    private const string SETTER = 'set';

    /**
     * The project's types and what each stands below, built once per run.
     */
    private TypeFamilyIndex $types;

    /**
     * The start of a setter that links and saves.
     */
    private const string SAVING_SETTER = 'assign';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeSetters(...),
        ];
    }

    /**
     * Rewrites every hand write of a linked column to its setter.
     */
    private function writeSetters(CodebaseTree $tree): void
    {
        $this->types = new TypeFamilyIndex($tree);
        $facts = [];

        foreach ($tree->files(self::MENTIONS) as $file) {
            array_push($facts, ...LinkSetterValidator::factsOf($file->statements, $file->path));
        }

        $setters = [];

        foreach (LinkSetterValidator::handWritesOf($facts) as [$write, $setter]) {
            $setters[$write['class']][$write['column']] = $setter;
        }

        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $this->rewriteClass($tree, $file, $class, $setters);
            }
        }
    }

    /**
     * Rewrites the hand writes in the methods of one class.
     *
     * @param  CodebaseTree  $tree
     * @param  TreeFile  $file
     * @param  Class_  $class
     * @param  array<string, array<string, string>>  $setters  the setter of each column, by the class of its model
     */
    private function rewriteClass(CodebaseTree $tree, TreeFile $file, Class_ $class, array $setters): void
    {
        $name = $class->namespacedName?->toString() ?? '';

        foreach ($class->getMethods() as $method) {
            foreach (LinkSetterValidator::writesIn($method, $name) as [$assign, $target]) {
                $column = LinkSetterValidator::columnOf($assign);
                $setter = $setters[$target][$column] ?? null;
                $statement = $assign->getAttribute('parent');

                if ($setter !== null && $statement instanceof Expression) {
                    $this->rewriteWrite($tree, $file, $class, $statement, $assign, $setter, $target);
                }
            }
        }
    }

    /**
     * Puts the setter in place of the write, and the saving setter in place of the write and the save after it.
     */
    private function rewriteWrite(
        CodebaseTree $tree,
        TreeFile $file,
        Class_ $class,
        Expression $statement,
        Assign $assign,
        string $setter,
        string $target,
    ): void {
        $owner = $assign->var instanceof PropertyFetch ? $assign->var->var : null;
        $optionMap = LinkSetterValidator::optionIdCallOf($assign->expr);
        $record = $assign->expr instanceof PropertyFetch || $assign->expr instanceof MethodCall ? $assign->expr->var : null;
        $record = $optionMap === null ? $record : $optionMap->var;

        if ($owner === null || $record === null) {
            return;
        }

        $isLinked = $optionMap === null
            ? $this->isLinkedRecord($tree, $class, $record, $target, $setter)
            : $this->isLinkedOption($tree, $class, $optionMap, $target, $setter);

        if (! $isLinked) {
            fwrite(STDERR, "by hand: {$file->path}:{$assign->getStartLine()}: the id is not read from a {$setter} record\n");

            return;
        }

        $column = LinkSetterValidator::columnOf($assign);
        $save = self::saveAfter($statement, $owner);
        $name = $save === null ? $setter : self::SAVING_SETTER.substr($setter, strlen(self::SETTER));
        $file->replace($statement, new Expression(new MethodCall($owner, $name, [new Arg($record)])));

        if ($save !== null) {
            self::drop($file, $save);
        }

        if ($optionMap !== null) {
            self::dropUnusedReader($file, $class, $optionMap);
        }
    }

    /**
     * Whether the Option the id is read from holds the record the setter links: the method that reads the id takes
     * that record, and the column may be empty.
     */
    private function isLinkedOption(CodebaseTree $tree, Class_ $class, MethodCall $map, string $target, string $setter): bool
    {
        $reader = self::readerOf($class, $map);
        $type = $reader?->params[0]->type ?? null;
        $recordType = $type instanceof Name ? CodebaseTree::resolvedNameOf($type) : null;
        $related = $this->setterTypeOf($tree, $target, $setter)
            ?? $this->relatedClassOf($tree, $target, lcfirst(substr($setter, strlen(self::SETTER))));
        $column = substr(Str::snake(substr($setter, strlen(self::SETTER))), 0).'_id';

        return $recordType !== null && $related !== null && $this->mayBeEmpty($tree, $target, $column)
            && ($recordType === $related || $this->types->isBelow($recordType, $related));
    }

    /**
     * The method of the class the map call names to read the id, or none.
     */
    private static function readerOf(Class_ $class, MethodCall $map): ClassMethod|null
    {
        $reference = $map->getArgs()[0]->value;
        $name = $reference instanceof StaticCall || $reference instanceof MethodCall ? $reference->name : null;

        return $name instanceof Identifier ? $class->getMethod($name->toString()) : null;
    }

    /**
     * Deletes the method that read the id when nothing in the class names it any longer.
     */
    private static function dropUnusedReader(TreeFile $file, Class_ $class, MethodCall $map): void
    {
        $reader = self::readerOf($class, $map);

        if ($reader === null || ! $reader->isPrivate()) {
            return;
        }

        $name = $reader->name->toString();
        $isNamed = TreeFile::findIn($class->stmts, static fn (Node $node): bool => ($node instanceof StaticCall || $node instanceof MethodCall)
            && $node->name instanceof Identifier && $node->name->toString() === $name) !== [];

        if ($isNamed) {
            return;
        }

        $class->stmts = array_values(array_filter($class->stmts, static fn (Node $kept): bool => $kept !== $reader));

        $file->markChanged();
    }

    /**
     * Whether the value the id is read from is the record the setter links, read from the tree: its type is the class
     * the relation behind the setter names, or one below it.
     */
    private function isLinkedRecord(CodebaseTree $tree, Class_ $class, Expr $record, string $target, string $setter): bool
    {
        $recordType = match (true) {
            $record instanceof Variable && is_string($record->name) => TreeTypeReader::variableTypeOf($record->name, $record, $class),
            $record instanceof PropertyFetch => TreeTypeReader::propertyTypeOf($record, $class),
            default => null,
        };
        $related = $this->setterTypeOf($tree, $target, $setter)
            ?? self::actorTypeOf($class, $setter)
            ?? $this->relatedClassOf($tree, $target, lcfirst(substr($setter, strlen(self::SETTER))));

        return $recordType !== null && $related !== null
            && ($recordType === $related || $this->types->isBelow($recordType, $related));
    }

    /**
     * The class the setter takes, when the tree holds the setter: a setter written by hand, such as an actor's.
     */
    private function setterTypeOf(CodebaseTree $tree, string $target, string $setter): string|null
    {
        $type = $tree->methodOf($target, $setter)?->params[0]->type ?? null;
        $type = $type instanceof UnionType ? $type->types[0] : $type;
        $class = $type instanceof Name ? CodebaseTree::resolvedNameOf($type) : null;

        return $class === Option::class ? null : $class;
    }

    /**
     * The actor a model that uses BelongsToOneActor links through setActor, also when the trait is outside the tree.
     */
    private static function actorTypeOf(Class_ $class, string $setter): string|null
    {
        $isActorSetter = $setter === self::SETTER.ucfirst(IdRelationValidator::ACTOR_RELATION);

        return $isActorSetter && IdRelationValidator::usesActorTrait($class) ? Actor::class : null;
    }

    /**
     * The model the relation of the class links, from the class its body names first, or none when it names none.
     */
    private function relatedClassOf(CodebaseTree $tree, string $target, string $relation): string|null
    {
        $method = $tree->methodOf($target, $relation);

        if ($method === null) {
            return null;
        }

        foreach (TreeFile::findIn(array_values($method->stmts ?? []), self::isClassName(...)) as $fetch) {
            if ($fetch instanceof ClassConstFetch && $fetch->class instanceof Name) {
                return CodebaseTree::resolvedNameOf($fetch->class);
            }
        }

        return null;
    }

    /**
     * Whether the node names a class with ::class.
     */
    private static function isClassName(Node $node): bool
    {
        return $node instanceof ClassConstFetch && $node->name instanceof Identifier && $node->name->toString() === 'class';
    }

    /**
     * Whether the model's column may hold no id, so its setter takes an Option; never for an actor.
     */
    private function mayBeEmpty(CodebaseTree $tree, string $target, string $column): bool
    {
        $declaration = $tree->classDeclaration($target);

        return $column !== IdRelationValidator::ACTOR_COLUMN
            && $declaration instanceof Class_
            && RelationApiWriter::mayBeEmpty($declaration, $column);
    }

    /**
     * The statement right after the write when it saves the same model and does nothing else.
     */
    private static function saveAfter(Expression $statement, Expr $owner): Expression|null
    {
        $parent = $statement->getAttribute('parent');
        $statements = is_object($parent) && property_exists($parent, 'stmts') && is_array($parent->stmts) ? $parent->stmts : [];
        $position = array_search($statement, $statements, true);
        $next = is_int($position) ? ($statements[$position + 1] ?? null) : null;
        $call = $next instanceof Expression ? $next->expr : null;
        $isSave = $call instanceof MethodCall && $call->name instanceof Identifier && $call->name->toString() === 'save'
            && $call->getArgs() === [] && self::isSameVariable($call->var, $owner);

        return $isSave ? $next : null;
    }

    /**
     * Whether both are the same variable, such as $this.
     */
    private static function isSameVariable(Expr $one, Expr $other): bool
    {
        return $one instanceof Variable && $other instanceof Variable && $one->name === $other->name;
    }

    /**
     * Takes the statement out of its parent.
     */
    private static function drop(TreeFile $file, Expression $statement): void
    {
        $parent = $statement->getAttribute('parent');

        $parent->stmts = array_values(array_filter($parent->stmts, static fn (object $kept): bool => $kept !== $statement));

        $file->markChanged();
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a written record id becomes its setter, the saving setter where a save follows, and an Option where the column may be empty; a plain id is left',
                        new LinkSetterWriter(),
                        [
                            'tests/Fixtures/RefactorTools/LinkSetters/Models/Room.php',
                            'tests/Fixtures/RefactorTools/LinkSetters/Models/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
