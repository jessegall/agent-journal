<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ToolTestSections\Project\Tools\Refactoring\PHP\Tools;

/**
 * A class of the tool folder that is no tool.
 */
final class PlainHelper
{
    public function name(): string
    {
        return 'helper';
    }
}
