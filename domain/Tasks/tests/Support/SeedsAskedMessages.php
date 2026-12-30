<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Models\Task;

/**
 * Seeds messages of the signed-in actor to an agent, and tasks blocked on them.
 */
trait SeedsAskedMessages
{
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsTasks;

    /**
     * The id of a new task of the signed-in actor.
     */
    private string $taskId;

    /**
     * The id of the chat of the signed-in actor and the other one.
     */
    private string $inboxId;

    /**
     * The one the signed-in actor writes to.
     */
    private Actor $other;

    /**
     * The signed-in one who writes and blocks.
     */
    private Actor $writer;

    /**
     * Makes the task, the other actor and the chat of both.
     */
    private function seedChat(): void
    {
        $this->taskId = $this->task()->id;
        $this->other = $this->agentActor();
        $this->writer = $this->actor();
        $this->inboxId = $this->openInbox('Talk', [$this->writer, $this->other])->id;
    }

    /**
     * The id of a new message of the actor in the chat.
     *
     * @param  Actor  $writer
     * @param  bool  $requestsAnswer
     * @param  Option<string>  $repliesTo
     * @return string
     */
    private function messageOf(Actor $writer, bool $requestsAnswer = true, Option $repliesTo = new None()): string
    {
        return $this->asActor($writer, fn (): string => $this->domain(InboxesApi::class)->send(
            $this->inboxId,
            'May I go on?',
            repliesToMessageId: $repliesTo,
            requestsAnswer: new Some($requestsAnswer),
        )->id);
    }

    /**
     * Blocks the task on the message.
     */
    private function blockOn(string $messageId): void
    {
        $data = BlockTaskData::new('Waiting for an answer.', ["message:{$messageId}"]);

        $this->dispatch(new BlockTaskCommand($this->taskId, $data));
    }

    /**
     * The task as it stands now.
     */
    private function blockedTask(): Task
    {
        return Task::query()->findOrFail($this->taskId);
    }
}
