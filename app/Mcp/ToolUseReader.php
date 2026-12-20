<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Mcp\Attributes\ToolUse;

/**
 * Reads what a journal tool in a hook call does when it reads, writes or runs something outside the journal.
 */
final readonly class ToolUseReader
{
    public function __construct(private ToolIndex $tools) {}

    /**
     * The call with what its journal tool does; the same call for any other tool.
     */
    public function withToolUse(HookCall $call): HookCall
    {
        if ($call->toolType->isNot(ToolType::Journal)) {
            return $call;
        }

        $class = $call->toolName->map(JournalTool::nameOf(...))->flatMap($this->tools->classNamed(...));

        return $class->flatMap(ToolUse::of(...))->map($call->withToolType(...))->getOrElse($call);
    }
}
