<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Tasks\Contracts\TaskWaitSource;
use Domain\Tasks\Dto\TaskWaitTarget;
use Domain\Tasks\Exceptions\TaskRefused;
use Override;

/**
 * Lets a task wait for the answer to a message its blocker wrote and asked an answer to.
 */
final readonly class MessageWaitSource implements TaskWaitSource
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function type(): string
    {
        return 'message';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(Actor $actor, string $subjectId): Option
    {
        $filters = MessageFilters::all()->only($subjectId)->forActor($actor)->withDelivery($actor);

        return Option::fromValue($this->inboxes->findMessages($filters)->first())
            ->map(fn (MessageContract $message): TaskWaitTarget => $this->awaitable($actor, $message));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(Actor $actor): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function targets(array $subjectIds): array
    {
        $targets = [];

        foreach ($this->inboxes->findMessages(MessageFilters::all()->only($subjectIds)) as $message) {
            $targets[$message->id] = self::targetOf($message, false);
        }

        return $targets;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingForUser(): Option
    {
        return new None();
    }

    /**
     * The message as what is waited for; refused when the actor did not write it or asked for no answer.
     */
    private function awaitable(Actor $actor, MessageContract $message): TaskWaitTarget
    {
        if ($message->actorId !== $actor->actorId()) {
            throw TaskRefused::strangeMessage($message->number);
        }

        if (! $message->requestsAnswer) {
            throw TaskRefused::messageAsksNothing($message->number);
        }

        $isArchived = $this->inboxes->findById($message->inboxId)
            ->filter(static fn (InboxContract $inbox): bool => $inbox->isArchived)
            ->isDefined();

        return self::targetOf($message, $message->hasAnswer() || $isArchived);
    }

    /**
     * The message as a screen and an agent name it.
     */
    private static function targetOf(MessageContract $message, bool $isOver): TaskWaitTarget
    {
        return new TaskWaitTarget(
            $message->id,
            __('tasks.waits.message.line', ['number' => $message->number]),
            __('tasks.waits.message.over', ['number' => $message->number]),
            $isOver,
            inboxId: new Some($message->inboxId),
        );
    }
}
