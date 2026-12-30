<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use Illuminate\Container\Attributes\Scoped;
use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\Enums\ToolType;

/**
 * Whether a hook call is about a journal tool that carries a credential or a sign-in, so nothing of it may be kept; a
 * journal tool the journal does not know counts as one.
 */
#[Scoped]
final readonly class SensitiveToolReader
{
    public function __construct(private ToolIndex $tools) {}

    /**
     * Whether the hook call is about a sensitive journal tool.
     */
    public function isSensitive(HookCall $call): bool
    {
        if ($call->toolType->isNot(ToolType::Journal)) {
            return false;
        }

        $class = $call->toolName->map(JournalTool::nameOf(...))->flatMap($this->tools->classNamed(...));

        return $class->map(SensitiveTool::isOn(...))->getOrElse(true);
    }
}
