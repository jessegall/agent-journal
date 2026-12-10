<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Tools;

use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * A tool that is not final and commits on its own.
 */
class CommittingTool extends RefactorTool
{
    protected function steps(): array
    {
        return [$this->write(...)];
    }

    private function write(CodebaseTree $tree): void
    {
        new Committer(true)->commit($tree, 'write');
    }
}
