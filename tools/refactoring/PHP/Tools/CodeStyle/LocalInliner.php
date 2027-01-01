<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Function_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\InlineLocalValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\ValueChangeReader;

/**
 * Fixes what InlineLocalValidator finds: writes the local's value in the return, yield or call argument that hands it
 * on, and drops the local. Takes no arguments.
 */
final class LocalInliner extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->inlineLocals(...)];
    }

    /**
     * Moves each such value into the statement after it, the last first so the positions stay right; a file an earlier
     * step of the run changed is left for the next run, since its code no longer matches its nodes.
     */
    #[AllowsEveryFile('it lays out every PHP file')]
    private function inlineLocals(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            if ($file->isTouched()) {
                continue;
            }

            foreach ($file->nodesOf(FunctionLike::class) as $function) {
                if (! $function instanceof ClassMethod && ! $function instanceof Function_ && ! $function instanceof Closure) {
                    continue;
                }

                $inlined = array_reverse(InlineLocalValidator::inlinedLocalsIn($function, $file->code), true);

                foreach ($inlined as $position => $name) {
                    $this->inline($file, $function, $position, $name);
                }
            }
        }
    }

    /**
     * Puts the value at its use and drops the setting.
     */
    private function inline(TreeFile $file, ClassMethod|Function_|Closure $function, int $position, string $name): void
    {
        $setting = $function->stmts[$position];
        $value = $setting instanceof Expression && $setting->expr instanceof Assign ? $setting->expr->expr : null;
        $use = self::firstUseAfter($function, $position, $name);

        if ($value === null || $use === null || self::runsOtherwiseAt($use, $value, array_slice($function->stmts, $position + 1))) {
            return;
        }

        $parent = $use->getAttribute('parent');
        $isOperand = $value instanceof BinaryOp && ($parent instanceof BinaryOp || $parent instanceof BooleanNot);

        if ($isOperand) {
            $value->setAttribute('origNode', null);

            $file->replace($parent, self::rebuiltWith($parent, $use, $value));
        } else {
            $file->replace($use, $value);
        }

        array_splice($function->stmts, $position, 1);

        $file->markChanged();
    }

    /**
     * Whether the value could come out differently at its use in the statements: it may not run there, or what runs before
     * it changes what it reads.
     *
     * @param  list<Stmt>  $statements
     */
    private static function runsOtherwiseAt(Variable $use, Expr $value, array $statements): bool
    {
        return ValueChangeReader::mayBeSkipped($use, $statements[0]) || ValueChangeReader::changesBefore($statements, $use, $value);
    }

    /**
     * The first use of the variable in the statements after the one that sets it.
     */
    private static function firstUseAfter(ClassMethod|Function_|Closure $function, int $position, string $name): Variable|null
    {
        foreach (array_slice($function->stmts, $position + 1) as $statement) {
            $use = NodeIndex::findFirst($statement, static fn (Node $node): bool => $node instanceof Variable && $node->name === $name);

            if ($use instanceof Variable) {
                return $use;
            }
        }

        return null;
    }

    /**
     * The operation anew with the value in the place of the variable, so it prints with the brackets its order needs.
     */
    private static function rebuiltWith(BinaryOp|BooleanNot $parent, Node $use, Expr $value): Expr
    {
        if ($parent instanceof BooleanNot) {
            return new BooleanNot($value);
        }

        $class = $parent::class;
        $left = $parent->left === $use ? $value : $parent->left;
        $right = $parent->right === $use ? $value : $parent->right;

        return new $class($left, $right);
    }

    // ----------[ Tests ]----------

    /**
     * Each local the next return or yield hands on is written in place, and nothing else changes.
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
                        'The value is written where it is handed on.',
                        new LocalInliner(),
                        ['tests/Fixtures/RefactorTools/InlineLocals/Shelf.php'],
                    ),
                ];
            }
        };
    }
}
