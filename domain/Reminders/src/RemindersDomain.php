<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Enums\Icon;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Notifications\NotificationsDomain;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Commands\FireReminder\FireReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Http\Pages\ReminderShowPage;
use Domain\Reminders\Http\Pages\RemindersIndexPage;
use Domain\Reminders\Jobs\FireDueReminders;
use Domain\Reminders\Mcp\Tools\CreateReminderTool;
use Domain\Reminders\Mcp\Tools\DeleteReminderTool;
use Domain\Reminders\Mcp\Tools\IndexRemindersTool;
use Domain\Reminders\Mcp\Tools\UpdateReminderTool;
use Domain\Reminders\Models\Reminder;
use Override;

/**
 * The Reminders domain: something to do at a time: a title and when it is due.
 */
#[Registers(
    models: ['reminder' => Reminder::class],
    commands: [
        CreateReminderCommand::class,
        UpdateReminderCommand::class,
        DeleteReminderCommand::class,
        FireReminderCommand::class,
    ],
    tools: [IndexRemindersTool::class, CreateReminderTool::class, UpdateReminderTool::class, DeleteReminderTool::class],
    pages: [RemindersIndexPage::class, ReminderShowPage::class],
    extensions: [FireDueReminders::class],
)]
final readonly class RemindersDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('reminders.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('reminders.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class, AgentsDomain::class, NotificationsDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'reminders.index',
                __('reminders.navigation.label'),
                Icon::Clock,
                section: NavigationSection::Work,
                position: 30,
            ),
        );
    }
}
