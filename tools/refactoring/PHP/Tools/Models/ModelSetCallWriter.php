<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Illuminate\Database\Eloquent\Model;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * Fixes what ModelAssignCallValidator finds: each assign<Link>(...) a model calls in its own methods becomes
 * set<Link>(...), followed by a save of the same record unless a save follows already. Run as
 * php tools/refactor model-set-calls [--apply].
 */
final class ModelSetCallWriter extends RefactorTool
{
    /**
     * The start of a setter that links and saves.
     */
    private const string SAVING_SETTER = 'assign';

    /**
     * The start of a setter that links without saving.
     */
    private const string SETTER = 'set';

    /**
     * The words of the files that can hold such a call.
     */
    private const array MENTIONS = ['->assign'];

    /**
     * Every call of a saving setter the class makes on itself, $this->assign<Link>(...); one on another record is that
     * record's own change.
     *
     * @param  Class_  $class
     * @return list<MethodCall>
     */
    public static function assignCallsIn(Class_ $class): array
    {
        $calls = new NodeFinder()->find($class->getMethods(), self::isAssignCall(...));

        return array_values(array_filter($calls, static fn (Node $call): bool => $call instanceof MethodCall));
    }

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeSetCalls(...)];
    }

    /**
     * Rewrites every saving setter a model calls into the setter and a save.
     */
    private function writeSetCalls(CodebaseTree $tree): void
    {
        $types = new TypeFamilyIndex($tree);

        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $name = $class->namespacedName?->toString();

                if ($name !== null && $types->isBelow($name, Model::class)) {
                    self::writeSetCallsIn($file, $class);
                }
            }
        }
    }

    /**
     * Rewrites the saving setters the class calls as whole statements; one inside a larger statement is left.
     */
    private static function writeSetCallsIn(TreeFile $file, Class_ $class): void
    {
        foreach (self::assignCallsIn($class) as $call) {
            $method = $call->name;

            if (! $method instanceof Identifier) {
                continue;
            }

            $statement = $call->getAttribute('parent');
            $parent = $statement instanceof Expression ? $statement->getAttribute('parent') : null;
            $siblings = self::statementsOf($parent);
            $position = array_search($statement, $siblings, true);

            if ($position === false) {
                fwrite(STDERR, "by hand: {$file->path}:{$call->getStartLine()}: {$method} is not a statement of its own\n");

                continue;
            }

            $name = self::SETTER.substr($method->toString(), strlen(self::SAVING_SETTER));
            $next = $siblings[$position + 1] ?? null;
            $set = new Expression(new MethodCall($call->var, $name, $call->args));

            $added = self::isSaveOf($next, $call->var) ? [$set] : [
                $set,
                new Expression(new MethodCall($call->var, 'save')),
            ];

            array_splice($siblings, $position, 1, $added);

            $parent->stmts = $siblings;

            $file->markChanged();
        }
    }

    /**
     * The statements the node holds; none for a node that holds no list of statements.
     *
     * @param  mixed  $node
     * @return list<mixed>
     */
    private static function statementsOf(mixed $node): array
    {
        if (! $node instanceof Node || ! property_exists($node, 'stmts') || ! is_array($node->stmts)) {
            return [];
        }

        return array_values($node->stmts);
    }

    /**
     * Whether the node calls a saving setter on the object itself.
     */
    private static function isAssignCall(Node $node): bool
    {
        return $node instanceof MethodCall && $node->name instanceof Identifier
            && $node->var instanceof Expr\Variable && $node->var->name === 'this'
            && preg_match('/^'.self::SAVING_SETTER.'[A-Z]/', $node->name->toString()) === 1;
    }

    /**
     * Whether the statement saves the same record and does nothing else.
     */
    private static function isSaveOf(Node|null $statement, Expr $record): bool
    {
        $call = $statement instanceof Expression ? $statement->expr : null;

        $isSave = $call instanceof MethodCall && $call->name instanceof Identifier && $call->name->toString() === 'save'
            && $call->getArgs() === [];

        return $isSave && $call->var instanceof Expr\Variable && $record instanceof Expr\Variable
            && $call->var->name === $record->name;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a model that calls its saving setter with and without a save after it.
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
                        'a saving setter becomes the setter and a save, or the setter alone where a save follows',
                        new ModelSetCallWriter(),
                        ['tests/Fixtures/RefactorTools/ModelSetCalls/Lamp.php'],
                    ),
                ];
            }
        };
    }
}
