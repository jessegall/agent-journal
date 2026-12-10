<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\HookPayload;
use App\Drivers\JsonHooks;
use App\Engine\Drivers\Enums\ToolType;

/**
 * Claude's hooks: its shell tool reports what it printed as stdout and stderr.
 */
final readonly class Hooks extends JsonHooks
{
    /**
     * Claude's tools by what they do; Bash may read or write.
     */
    private const array TOOL_TYPES = [
        'Read' => ToolType::Read,
        'Glob' => ToolType::Read,
        'Grep' => ToolType::Read,
        'LS' => ToolType::Read,
        'WebFetch' => ToolType::Read,
        'WebSearch' => ToolType::Read,
        'Write' => ToolType::Write,
        'Edit' => ToolType::Write,
        'MultiEdit' => ToolType::Write,
        'NotebookEdit' => ToolType::Write,
        'Bash' => ToolType::Shell,
    ];

    public const string PROVIDER = 'claude';

    /**
     * The agent image holds the journal's hooks and settings as Claude's managed configuration, so a call reads the
     * project's settings only.
     */
    public const array SETTINGS = [
        '--setting-sources',
        'project',
    ];

    protected function typeOf(string $toolName): ToolType
    {
        return self::TOOL_TYPES[$toolName] ?? ToolType::Other;
    }

    protected function outputOf(HookPayload $hook): string
    {
        return $hook->responseStdout().$hook->responseStderr();
    }
}
