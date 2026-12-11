<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\Resources\ReminderResource;
use PhpOption\Option;

/**
 * The reads and writes of the Reminders domain.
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
     * Returns the reminder with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Reminder
    {
        return Reminder::query()->withId($id)->firstOrFail();
    }

    /**
     * Every reminder, newest number first, for a list page to page.
     *
     * @return ListQuery<Reminder>
     */
    public function listQuery(): ListQuery
    {
        return new ListQuery(Reminder::query()->newestNumberFirst());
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
        return $this->commands->dispatch(new UpdateReminderCommand(
            $actor->getKey(),
            $reminderId,
            $data,
        ));
    }

    /**
     * Deletes the reminder.
     */
    public function delete(Actor $actor, string $reminderId): void
    {
        $this->commands->dispatch(new DeleteReminderCommand($actor->getKey(), $reminderId));
    }
}
