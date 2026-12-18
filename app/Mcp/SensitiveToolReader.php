<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Reflection\Reflector;
use App\Mcp\Contracts\SensitiveTool;

/**
 * Whether a hook call is about a journal tool that carries a credential or a sign-in, so nothing of it may be kept; a
 * journal tool the journal does not know counts as one.
 */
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

        return $class->map(self::isSensitiveClass(...))->getOrElse(true);
    }

    /**
     * Whether the tool class is marked sensitive.
     */
    private static function isSensitiveClass(string $class): bool
    {
        return Reflector::matchesType($class, SensitiveTool::class);
    }
}
