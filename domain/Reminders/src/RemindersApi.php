<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\Resources\ReminderResource;

/**
 * The reads and writes of the Reminders domain.
 */
final readonly class RemindersApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------
    /**
     * The reminder with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<ReminderResource>
     */
    public function find(string $id): Option
    {
        return Reminder::findById($id)->map(static fn(Reminder $reminder): ReminderResource => $reminder->asResource());
    }

    /**
     * Returns the reminder with the id, and fails when there is none.
     */
    public function findOrFail(string $id): ReminderResource
    {
        return Reminder::query()->findOrFail($id)->asResource();
    }

    // ----------[ Writes ]----------

    /**
     * Creates a reminder for the actor and gives back its resource.
     */
    public function create(CreateReminderData $data): ReminderResource
    {
        return $this->commands->dispatch(new CreateReminderCommand($data));
    }

    /**
     * Updates the reminder and gives back its resource.
     */
    public function update(string $reminderId, UpdateReminderData $data): ReminderResource
    {
        return $this->commands->dispatch(new UpdateReminderCommand($reminderId, $data));
    }

    /**
     * Deletes the reminder.
     */
    public function delete(string $reminderId): void
    {
        $this->commands->dispatch(new DeleteReminderCommand($reminderId));
    }
}
