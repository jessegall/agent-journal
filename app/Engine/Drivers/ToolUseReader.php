<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what a journal tool in a hook call does when it reads, writes or runs something outside the journal.
 */
#[Scoped]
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
