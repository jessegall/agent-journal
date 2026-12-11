<?php

declare(strict_types=1);

namespace Tests\Fixtures\PureValidators;

use Tests\Architecture\Engine\RefactorToolTestCase;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * A refactor tool that only changes the shared tree it is handed.
 */
final class PureRefactorTool extends RefactorTool
{
    protected function steps(): array
    {
        return [$this->defaultToNull(...)];
    }

    private function defaultToNull(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(Param::class) as [$file, $parameter]) {
            $parameter->default = new ConstFetch(new Name('null'));
            $file->markChanged();
        }
    }

    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase {};
    }
}
