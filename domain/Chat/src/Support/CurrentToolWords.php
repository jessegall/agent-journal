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
            ToolType::Read => __('chat.pages.started_agents.now.read'),
            ToolType::Web => __('chat.pages.started_agents.now.web'),
            ToolType::Write => __('chat.pages.started_agents.now.write'),
            ToolType::Shell => __('chat.pages.started_agents.now.shell'),
            ToolType::Journal => __('chat.pages.started_agents.now.journal'),
            ToolType::Agent => __('chat.pages.started_agents.now.started_agent'),
            ToolType::Skill => __('chat.pages.started_agents.now.skill'),
            ToolType::Other => __('chat.pages.started_agents.now.other'),
        };
    }
}
