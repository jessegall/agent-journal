<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\TernaryReturnValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what TernaryReturnValidator finds: a return of a ternary becomes an if that returns the first branch, and a
 * return of the other after it, again until no such return is left; a branch that throws stays a throw.
 */
final class TernaryReturnWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->splitReturns(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function splitReturns(CodebaseTree $tree): void
    {
        foreach ($tree->files('?') as $file) {
            $returns = self::ternaryReturnsOf($file->statements);

            while ($returns !== []) {
                $splitCount = count(array_filter(array_map(self::split(...), $returns)));

                if ($splitCount === 0) {
                    break;
                }

                $file->markChanged();

                $returns = self::ternaryReturnsOf($file->statements);
            }
        }
    }

    /**
     * Each return of a ternary in the statements as they stand now, read afresh after every split.
     *
     * @param  array<Node>  $statements
     * @return list<Return_>
     */
    private static function ternaryReturnsOf(array $statements): array
    {
        $finder = new NodeFinder();
        $returns = $finder->findInstanceOf($statements, Return_::class);

        return array_values(array_filter($returns, TernaryReturnValidator::isTernaryReturn(...)));
    }

    /**
     * Puts an if that hands back the first branch, and a statement that hands back the other, where the return stood;
     * whether it found the return in its list of statements.
     */
    private static function split(Return_ $return): bool
    {
        /** @var Ternary $ternary */
        $ternary = $return->expr;
        $container = $return->getAttribute('parent');
        $first = self::exitWith($ternary->if ?? $ternary->cond);
        $early = new Stmt\If_($ternary->cond, ['stmts' => [$first]]);

        $first->setAttribute('parent', $early);

        $otherwise = self::exitWith($ternary->else);

        $early->setAttribute('parent', $container);
        $otherwise->setAttribute('parent', $container);
        $otherwise->setAttribute('comments', []);

        foreach ($container->getSubNodeNames() as $property) {
            $statements = is_array($container->$property) ? array_values($container->$property) : [];
            $position = array_search($return, $statements, true);

            if ($position !== false) {
                array_splice($container->$property, $position, 1, [$early, $otherwise]);

                $early->setAttribute('comments', $return->getComments());

                return true;
            }
        }

        return false;
    }

    /**
     * The statement that hands back a branch: a throw stays a throw, anything else is returned.
     */
    private static function exitWith(Expr $branch): Stmt
    {
        if ($branch instanceof Throw_) {
            return new Stmt\Expression($branch);
        }

        $return = new Return_($branch);

        $branch->setAttribute('parent', $return);

        return $return;
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: each return of a ternary becomes an if and a return.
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
                        'each return of a ternary becomes an if that returns early and a return of the rest',
                        new TernaryReturnWriter(),
                        [
                            'tests/Fixtures/RefactorTools/TernaryReturns/Picker.php',
                        ],
                    ),
                ];
            }
        };
    }
}
