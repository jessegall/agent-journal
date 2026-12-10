<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Deprecated\Domains\Domain;
use App\Deprecated\Http\Navigation\Contracts\NavigationProvider;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Mcp\Contracts\McpToolProvider;
use App\Deprecated\Skills\Contracts\SkillProvider;
use Domain\Reminders\Support\Skills\RemindersSkill;

/**
 * @deprecated
 */
final class RemindersDomain extends Domain implements
    McpToolProvider,
    NavigationProvider,
    SkillProvider
{
    public function description(): string
    {
        return 'Scheduled reminders';
    }

    public function navigation(): array
    {
        return [NavigationItem::link('list', 'Reminders', 'reminders.list', Icon::Reminder, position: 35)->offSidebar()];
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [];
    }

    public function skills(): array
    {
        return [RemindersSkill::class];
    }

    public function mcpResources(): array
    {
        return [];
    }

    public function overviewContributions(): array
    {
        return [];
    }
}
