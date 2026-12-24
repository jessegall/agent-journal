<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Enums\ToolType;

/**
 * What an agent does now, in a few words, from the sort of tool it uses.
 */
final class CurrentToolWords
{
    /**
     * The words for a tool of the type, without what the tool was given.
     */
    public static function of(ToolType $type): string
    {
        return match ($type) {
            ToolType::Read => __('chat.pages.subagents.now.read'),
            ToolType::Web => __('chat.pages.subagents.now.web'),
            ToolType::Write => __('chat.pages.subagents.now.write'),
            ToolType::Shell => __('chat.pages.subagents.now.shell'),
            ToolType::Journal => __('chat.pages.subagents.now.journal'),
            ToolType::Subagent => __('chat.pages.subagents.now.subagent'),
            ToolType::Skill => __('chat.pages.subagents.now.skill'),
            ToolType::Other => __('chat.pages.subagents.now.other'),
        };
    }
}
