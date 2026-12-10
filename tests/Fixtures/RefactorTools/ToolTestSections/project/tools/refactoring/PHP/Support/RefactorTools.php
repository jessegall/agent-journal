<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolTestSections\Project\Tools\Refactoring\PHP\Support;

/**
 * The registry the tool reads: it lists SampleTool and no other tool.
 */
final class RefactorTools
{
    public const array ALL = [
        SampleTool::class,
    ];
}
