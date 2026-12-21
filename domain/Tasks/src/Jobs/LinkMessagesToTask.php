<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Models\Message;
use Domain\Tasks\Models\Task;

/**
 * Links the messages a task comes from to the task, so each shows what became of it.
 */
final readonly class LinkMessagesToTask implements Job
{
    /**
     * @param  string  $taskId
     * @param  list<string>  $messageIds
     */
    public function __construct(public string $taskId, public array $messageIds) {}

    /**
     * Links the messages; one that is gone or linked already is left out.
     */
    public function handle(InboxesApi $inboxes, LinkReader $links, CommandBus $commands): void
    {
        if ($this->messageIds === []) {
            return;
        }

        $task = RecordReference::to(Task::class, $this->taskId);
        $found = $inboxes->messageHeaders(MessageFilters::acrossInboxes()->only($this->messageIds));

        foreach ($found->keys() as $messageId) {
            $message = RecordReference::to(Message::class, $messageId);

            if (! $links->isLinked($message, $task)) {
                $commands->dispatch(new CreateLinkCommand($message->toText(), $task->toText()));
            }
        }
    }
}
