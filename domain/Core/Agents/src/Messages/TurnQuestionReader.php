<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Support\OutsiderReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Override;

/**
 * Finds the question of a turn among the messages of all the agent's inboxes.
 */
final readonly class TurnQuestionReader implements Contracts\TurnQuestionReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private OutsiderReader $outsiders,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionFor(string $actorId, string $chatInboxId, array $givenMessageIds): Option
    {
        $filters = $this->startingMessages($actorId, $givenMessageIds);

        $questions = $this->inboxes->findMessages($filters)->values()->filter(
            static fn (MessageContract $message): bool => $message->actorId !== $actorId
                && $message->inboxId !== $chatInboxId
                && $message->quotedMessage()->isEmpty(),
        );

        $isGiven = $givenMessageIds !== [];

        return Option::fromValue($questions->last())
            ->filter(fn (MessageContract $question): bool => $isGiven || ! $this->outsiders->isIn($question->inboxId));
    }

    /**
     * The messages the journal gave the agent to start the turn; the last it read when it gave none.
     *
     * @param  string  $actorId
     * @param  list<string>  $givenMessageIds
     * @return MessageFilters
     */
    private function startingMessages(string $actorId, array $givenMessageIds): MessageFilters
    {
        $filters = MessageFilters::acrossInboxes()->withQuoteAndFiles();

        if ($givenMessageIds !== []) {
            return $filters->only($givenMessageIds);
        }

        return $filters->newestSeenPerInboxOf($this->actors->actorOf($actorId))->last(1);
    }
}
