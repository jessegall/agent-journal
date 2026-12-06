<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Domain;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Mcp\Contracts\McpToolProvider;
use App\Skills\Contracts\SkillProvider;
use App\Support\NamespaceExports;
use Domain\Reminders\Policies\ReminderPolicy;
use Domain\Reminders\Support\Skills\RemindersSkill;

final class RemindersDomain extends Domain implements
    McpToolProvider,
    NavigationProvider,
    PolicyProvider,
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

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->build();
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                ReminderPolicy::class,
                [AccessType::Read, AccessType::Create, AccessType::Edit],
            ),
        ];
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
