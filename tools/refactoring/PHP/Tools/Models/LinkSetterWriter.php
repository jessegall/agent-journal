<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Options\Some;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Models\IdRelationValidator;
use Tests\Architecture\Validators\Models\LinkSetterValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Rewrites each record id written by hand into a linked id column to the setter its relation gives: set<Link>, or
 * assign<Link> where a save of the same model follows, which the setter then does. A column that may be empty gets
 * its record in an Option.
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
                    $this->rewriteWrite($tree, $file, $statement, $assign, $setter, $target);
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
        Expression $statement,
        Assign $assign,
        string $setter,
        string $target,
    ): void {
        $owner = $assign->var instanceof PropertyFetch ? $assign->var->var : null;
        $record = $assign->expr instanceof PropertyFetch || $assign->expr instanceof MethodCall ? $assign->expr->var : null;

        if ($owner === null || $record === null) {
            return;
        }

        $column = LinkSetterValidator::columnOf($assign);
        $save = self::saveAfter($statement, $owner);
        $name = $save === null ? $setter : self::SAVING_SETTER.substr($setter, strlen(self::SETTER));
        $value = $record;

        if ($this->mayBeEmpty($tree, $target, $column)) {
            $value = new New_(new Name('Some'), [new Arg($record)]);

            $file->import(Some::class);
        }

        $file->replace($statement, new Expression(new MethodCall($owner, $name, [new Arg($value)])));

        if ($save !== null) {
            self::drop($file, $save);
        }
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
