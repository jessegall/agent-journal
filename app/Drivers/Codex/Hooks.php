<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\HookPayload;
use App\Drivers\JsonHooks;
use App\Engine\Drivers\Enums\ToolType;

/**
 * Codex's hooks: its shell tool reports what it printed as one text.
 */
final readonly class Hooks extends JsonHooks
{
    /**
     * Codex's tools by what they do: it edits files through apply_patch and reads them through the shell.
     */
    private const array TOOL_TYPES = [
        'apply_patch' => ToolType::Write,
        'Bash' => ToolType::Shell,
    ];

    public const string PROVIDER = 'codex';

    protected function typeOf(string $toolName): ToolType
    {
        return self::TOOL_TYPES[$toolName] ?? ToolType::Other;
    }

    protected function outputOf(HookPayload $hook): string
    {
        return $hook->responseText();
    }
}
