<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\CreateReminder\CreateReminderHandler;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderHandler;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderHandler;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Mcp\Tools\CreateReminderTool;
use Domain\Reminders\Mcp\Tools\DeleteReminderTool;
use Domain\Reminders\Mcp\Tools\UpdateReminderTool;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\Resources\ReminderResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Reminders domain: something to do at a time: a title and when it is due. The one way in for every other part.
 */
final readonly class RemindersDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateReminderHandler::class,
            UpdateReminderHandler::class,
            DeleteReminderHandler::class,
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['reminder' => Reminder::class];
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
            new NavigationItem('reminders.index', 'Reminders', Icon::Reminder),
        );
    }

    // ----------[ Reads ]----------

    /**
     * The reminder with the id, if there is one.
     *
     * @return Option<Reminder>
     */
    public function find(string $id): Option
    {
        return Reminder::findById($id);
    }

    /**
     * Gives the reminder with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Reminder
    {
        return Reminder::query()->withId($id)->firstOrFail();
    }

    /**
     * Every reminder, newest number first, for a list page to page.
     *
     * @return Builder<Reminder>
     */
    public function listQuery(): Builder
    {
        return Reminder::query()->newestNumberFirst();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a reminder for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateReminderData $data): ReminderResource
    {
        return $this->commands->dispatch(new CreateReminderCommand($actor->getKey(), $data));
    }

    /**
     * Updates the reminder and gives back its resource.
     */
    public function update(Actor $actor, string $reminderId, UpdateReminderData $data): ReminderResource
    {
        return $this->commands->dispatch(new UpdateReminderCommand($actor->getKey(), $reminderId, $data));
    }

    /**
     * Deletes the reminder.
     */
    public function delete(Actor $actor, string $reminderId): void
    {
        $this->commands->dispatch(new DeleteReminderCommand($actor->getKey(), $reminderId));
    }
}
