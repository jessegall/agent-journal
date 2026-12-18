<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Domains\NavigationSection;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Actions\ActionDefinition;
use App\Http\Actions\Contracts\ActionMarkProvider;
use App\Http\Actions\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Http\Pages\ReminderShowPage;
use Domain\Reminders\Http\Pages\RemindersIndexPage;
use Domain\Reminders\Mcp\Tools\CreateReminderTool;
use Domain\Reminders\Mcp\Tools\DeleteReminderTool;
use Domain\Reminders\Mcp\Tools\IndexRemindersTool;
use Domain\Reminders\Mcp\Tools\UpdateReminderTool;
use Domain\Reminders\Models\Reminder;
use Override;

/**
 * The Reminders domain: something to do at a time: a title and when it is due.
 */
final readonly class RemindersDomain implements ActionMarkProvider, Domain, ScreenProvider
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
    public function actionMarks(): array
    {
        $line = new MarkPreview(__('reminders.mark.request'), Icon::Reminder);

        return [
            new ActionDefinition('reminders', MarkStep::Request, $line, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            IndexRemindersTool::class,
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
        return [];
    }

    #[Override]
    public function screens(): array
    {
        return [
            RemindersIndexPage::class,
            ReminderShowPage::class,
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

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('reminders.index', __('reminders.navigation.label'), Icon::Reminder, section: NavigationSection::Work, position: 30));
    }
}
