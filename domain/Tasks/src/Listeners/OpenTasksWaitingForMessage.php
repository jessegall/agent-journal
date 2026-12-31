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
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Models\TaskWait;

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
            $event instanceof MessageDeleted => $this->meet(
                $this->awaitedAmong($event->messageId),
                __('tasks.waits.message.taken_back'),
            ),
            $event instanceof InboxArchived, $event instanceof InboxDeleted => $this->meet(
                TaskWait::awaitedInInbox('message', $event->inboxId),
                __('tasks.waits.message.chat_gone'),
            ),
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
                    $this->meet([$awaited], __('tasks.waits.message.answered'));
                }
            }
        }
    }

    /**
     * Meets the waits on the messages; nothing for none.
     *
     * @param  list<string>  $messageIds
     * @param  string  $line
     */
    private function meet(array $messageIds, string $line): void
    {
        if ($messageIds !== []) {
            $this->commands->dispatch(new MeetTaskWaitsCommand('message', $messageIds, $line));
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
        return TaskWait::awaitedSubjects('message', [$messageId]);
    }
}
