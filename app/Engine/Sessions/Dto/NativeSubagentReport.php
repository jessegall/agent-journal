<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;

/**
 * What the hook calls of a run say about a native child: the title and the work it was given, the tool it used last and
 * what it wrote when it stopped.
 */
final class NativeSubagentReport extends JournalDto
{
    /**
     * @param  Option<string>  $title  none for a child whose start is not linked to a tool call
     * @param  Option<string>  $work
     * @param  Option<DriverRunHookCallResource>  $newestTool  none for a child that used no tool yet
     * @param  Option<string>  $result  none while it did not stop, and for one that stopped without words
     */
    public function __construct(
        public readonly Option $title,
        public readonly Option $work,
        public readonly Option $newestTool,
        public readonly Option $result,
    ) {}
}
