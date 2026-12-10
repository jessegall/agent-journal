<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Steps;

use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorStep;

/**
 * A step that keeps the contract.
 */
final readonly class KeptStep implements RefactorStep
{
    public function __invoke(CodebaseTree $tree): void {}
}
