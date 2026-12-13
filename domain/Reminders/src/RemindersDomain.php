<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Mcp\Tools\CreateReminderTool;
use Domain\Reminders\Mcp\Tools\DeleteReminderTool;
use Domain\Reminders\Mcp\Tools\UpdateReminderTool;
use Domain\Reminders\Models\Reminder;
use Override;

/**
 * The Reminders domain: something to do at a time: a title and when it is due.
 */
final readonly class RemindersDomain implements Domain
{
    // ----------[ Registration ]----------

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function api(): string
    {
        return RemindersApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateReminderCommand::class,
            UpdateReminderCommand::class,
            DeleteReminderCommand::class,
        ];
    }

    #[Override]
    public function mcpTools(): array
    {
        return [
            CreateReminderTool::class,
            UpdateReminderTool::class,
            DeleteReminderTool::class,
        ];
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
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'reminder' => Reminder::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new ReminderSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('reminders.index', 'Reminders', Icon::Reminder));
    }

    #[Override]
    public function pages(): array
    {
        return [];
    }
}
