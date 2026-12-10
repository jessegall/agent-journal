<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolTestSections\Project\Tools\Refactoring\PHP\Tools;

use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * A listed tool with no tests yet.
 */
final class SampleTool extends RefactorTool
{
    protected function steps(): array
    {
        return [];
    }
}
