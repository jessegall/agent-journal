<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a tool an agent calls does, as its driver declares it: only reads files, opens web pages, writes files, runs a shell
 * command (which may do all of them), is one of the journal's own tools, loads a skill, or something else.
 */
enum ToolType: string
{
    use ComparesSelf;
    case Read = 'read';
    case Web = 'web';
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
            self::Web => __('core.engine.drivers.tool_type.label.web'),
            self::Write => __('core.engine.drivers.tool_type.label.editing_files'),
            self::Shell => __('core.engine.drivers.tool_type.label.the_shell'),
            self::Journal => __('core.engine.drivers.tool_type.label.the_journals_tools'),
            self::Skill => __('core.engine.drivers.tool_type.label.skills'),
            self::Subagent => __('core.engine.drivers.tool_type.label.subagents'),
            self::Other => __('core.engine.drivers.tool_type.label.other_tools'),
        };
    }

    /**
     * The types a state that counts tool uses counts.
     *
     * @return non-empty-list<self>
     */
    public static function countedTypes(): array
    {
        return [self::Write, self::Shell, self::Subagent, self::Other];
    }

    /**
     * Whether a state that counts tool uses lets this tool through uncounted: reading, opening web pages, loading a skill and
     * the journal's own tools.
     */
    public function isAlwaysAllowed(): bool
    {
        return $this->isNotOneOf(...self::countedTypes());
    }
}
