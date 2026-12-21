<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a tool an agent calls does, as its driver declares it: only reads, writes files, runs a shell command (which may
 * do either), is one of the journal's own tools, loads a skill, or something else.
 */
enum ToolType: string
{
    use ComparesSelf;
    case Read = 'read';
    case Write = 'write';
    case Shell = 'shell';
    case Journal = 'journal';
    case Subagent = 'subagent';
    case Skill = 'skill';
    case Other = 'other';

    /**
     * The tools of the type in words, as a sentence names them.
     */
    public function label(): string
    {
        return match ($this) {
            self::Read => __('core.engine.drivers.tool_type.label.reading'),
            self::Write => __('core.engine.drivers.tool_type.label.editing_files'),
            self::Shell => __('core.engine.drivers.tool_type.label.the_shell'),
            self::Journal => __('core.engine.drivers.tool_type.label.the_journals_tools'),
            self::Skill => __('core.engine.drivers.tool_type.label.skills'),
            self::Subagent => __('core.engine.drivers.tool_type.label.subagents'),
            self::Other => __('core.engine.drivers.tool_type.label.other_tools'),
        };
    }

    /**
     * Whether a state that counts tool uses lets this tool through uncounted: reading, loading a skill and the journal's own tools.
     */
    public function isAlwaysAllowed(): bool
    {
        return match ($this) {
            self::Read, self::Journal, self::Skill => true,
            self::Write, self::Shell, self::Subagent, self::Other => false,
        };
    }
}
