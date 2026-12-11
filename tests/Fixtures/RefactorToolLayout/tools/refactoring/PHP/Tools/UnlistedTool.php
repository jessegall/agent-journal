<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Tools;

use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * A tool on the framework that RefactorTools::ALL does not list.
 */
final class UnlistedTool extends RefactorTool
{
    protected function steps(): array
    {
        return [$this->nothing(...)];
    }

    private function nothing(CodebaseTree $tree): void {}
}
