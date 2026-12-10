<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\Resources\ReminderResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The way into the Reminders domain: its reads and writes, for pages, tools, listeners, states and other domains.
 */
final readonly class RemindersStore
{
    public function __construct(private CommandBus $commands) {}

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
