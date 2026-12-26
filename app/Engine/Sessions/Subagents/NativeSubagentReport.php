<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Subagents;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Option;

/**
 * What the hook calls of a run say about a native child: the title and the work it was given, the sort of tool it
 * uses now and what it wrote when it stopped.
 */
final class NativeSubagentReport extends JournalDto
{
    /**
     * @param  Option<string>  $title  none for a child whose start is not linked to a tool call
     * @param  Option<string>  $work
     * @param  Option<ToolType>  $currentTool  none while it uses no tool
     * @param  Option<string>  $result  none while it did not stop, and for one that stopped without words
     */
    public function __construct(
        public readonly Option $title,
        public readonly Option $work,
        public readonly Option $currentTool,
        public readonly Option $result,
    ) {}
}
