<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Events\InboxArchived;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Models\Task;

/**
 * Opens the tasks that waited for the answer to a message once it is answered, taken back or its chat is gone.
 */
final readonly class OpenTasksWaitingForMessage
{
    public function __construct(private InboxesApi $inboxes, private CommandBus $commands) {}

    /**
     * Looks only at the messages a task waits for.
     */
    public function handle(MessageCreated|MessageDeleted|InboxArchived|InboxDeleted $event): void
    {
        match (true) {
            $event instanceof MessageCreated => $this->meetAnswered($event),
            $event instanceof MessageDeleted => $this->meetAll(
                $this->awaitedAmong($event->messageId),
                __('tasks.waits.message.taken_back'),
            ),
            $event instanceof InboxArchived => $this->meetAll(
                $this->awaitedIn($event->inboxId),
                __('tasks.waits.message.chat_gone'),
            ),
            $event instanceof InboxDeleted => $this->meetAll($this->awaitedGone(), __('tasks.waits.message.chat_gone')),
        };
    }

    /**
     * Meets the wait on the message the new one answers, unless its own writer wrote that answer.
     */
    private function meetAnswered(MessageCreated $event): void
    {
        foreach ($event->repliesToMessageId as $messageId) {
            foreach ($this->awaitedAmong($messageId) as $awaited) {
                $isOwn = $this->inboxes->findMessageById($awaited)
                    ->filter(static fn (MessageContract $message): bool => $message->actorId === $event->writerId)
                    ->isDefined();

                if (! $isOwn) {
                    $this->meetAll([$awaited], __('tasks.waits.message.answered'));
                }
            }
        }
    }

    /**
     * Meets the waits on each of the messages.
     *
     * @param  list<string>  $messageIds
     * @param  string  $line
     */
    private function meetAll(array $messageIds, string $line): void
    {
        foreach ($messageIds as $messageId) {
            $this->commands->dispatch(new MeetTaskWaitsCommand('message', $messageId, $line));
        }
    }

    /**
     * The message when a task waits for it.
     *
     * @param  string  $messageId
     * @return list<string>
     */
    private function awaitedAmong(string $messageId): array
    {
        if (Task::query()->awaiting('message', $messageId)->exists()) {
            return [$messageId];
        }

        return [];
    }

    /**
     * The awaited messages of the inbox.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function awaitedIn(string $inboxId): array
    {
        $awaited = $this->allAwaited();

        if ($awaited === []) {
            return [];
        }

        return $this->inboxes->findMessages(MessageFilters::inInbox($inboxId)->only($awaited))->keys()->values()->all();
    }

    /**
     * The awaited messages that are not there any more.
     *
     * @return list<string>
     */
    private function awaitedGone(): array
    {
        $awaited = $this->allAwaited();

        if ($awaited === []) {
            return [];
        }

        $kept = $this->inboxes->findMessages(MessageFilters::all()->only($awaited))->keys()->all();

        return array_values(array_diff($awaited, $kept));
    }

    /**
     * Every message a task waits for.
     *
     * @return list<string>
     */
    private function allAwaited(): array
    {
        $awaited = [];

        foreach (Task::query()->awaiting('message')->with('waits')->inPartsById() as $task) {
            $waits = $task->unmetWaits()->where('type', 'message');

            foreach ($waits->pluck('subject_id') as $messageId) {
                $awaited[$messageId] = $messageId;
            }
        }

        return array_values($awaited);
    }
}
