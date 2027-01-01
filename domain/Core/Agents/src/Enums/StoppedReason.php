<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

/**
 * A reason a stopped agent still needs attention.
 */
enum StoppedReason: string
{
    case Copy = 'copy';
    case CopyUnread = 'copy_unread';
    case Kept = 'kept';
    case LooseFiles = 'loose_files';
    case OpenChildren = 'open_children';
    case OpenWork = 'open_work';
    case Question = 'question';
    case Stopped = 'stopped';
    case UnmergedCommits = 'unmerged_commits';
    case Unread = 'unread';

    /**
     * The words an agent reads for the reason.
     */
    public function prompt(): string
    {
        return match ($this) {
            self::Copy => __('agents.prompts.stopped_agent.copy'),
            self::CopyUnread => __('agents.prompts.stopped_agent.copy_unread'),
            self::Kept => __('agents.prompts.stopped_agent.kept'),
            self::LooseFiles => __('agents.prompts.stopped_agent.loose_files'),
            self::OpenChildren => __('agents.prompts.stopped_agent.open_children'),
            self::OpenWork => __('agents.prompts.stopped_agent.open_work'),
            self::Question => __('agents.prompts.stopped_agent.question'),
            self::Stopped => __('agents.prompts.stopped_agent.stopped'),
            self::UnmergedCommits => __('agents.prompts.stopped_agent.unmerged_commits'),
            self::Unread => __('agents.prompts.stopped_agent.unread'),
        };
    }
}
