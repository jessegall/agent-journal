<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolTestSections\Project\Tools\Refactoring\PHP\Tools;

use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * A tool the registry does not list, with no tests yet.
 */
final class UnlistedTool extends RefactorTool
{
    protected function steps(): array
    {
        return [];
    }
}
