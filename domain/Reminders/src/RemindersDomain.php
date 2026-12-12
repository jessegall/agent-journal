<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Mcp\Tools\CreateReminderTool;
use Domain\Reminders\Mcp\Tools\DeleteReminderTool;
use Domain\Reminders\Mcp\Tools\UpdateReminderTool;
use Domain\Reminders\Models\Reminder;

/**
 * The Reminders domain: something to do at a time: a title and when it is due.
 */
final readonly class RemindersDomain implements Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function commands(): array
    {
        return [
            CreateReminderCommand::class,
            UpdateReminderCommand::class,
            DeleteReminderCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateReminderTool::class,
            UpdateReminderTool::class,
            DeleteReminderTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'reminder' => Reminder::class,
        ];
    }

    public function searchProvider(): SearchProvider
    {
        return new ReminderSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem(
                'reminders.index',
                'Reminders',
                Icon::Reminder,
            ),
        );
    }

    public function childPages(): array
    {
        return [];
    }
}
