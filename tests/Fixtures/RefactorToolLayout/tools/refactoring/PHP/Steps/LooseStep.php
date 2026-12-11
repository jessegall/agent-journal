<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorToolLayout\tools\refactoring\PHP\Steps;

use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * A step that does not implement RefactorStep.
 */
final readonly class LooseStep
{
    public function __invoke(CodebaseTree $tree): void {}
}
