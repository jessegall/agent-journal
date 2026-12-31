<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Messages;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use App\Engine\Sessions\RunDeliveries;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Dto\ChatPrompt;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\AgentAssignment;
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
        private DriverRunStore $runs,
        private RunDeliveries $deliveries,
        private OutsiderReader $outsiders,
        private TypedPromptReader $prompts,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function closingWordsOf(HookCall $call, Option $origin): Option
    {
        $words = trim((string) $call->closingWords());
        $refused = $origin->flatMap($this->runs->wordsOfRefusedStop(...))->map(trim(...));

        return Option::fromValue($words)->orElse($refused);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function onlyCloseReply(string $words, string $subject, Option $origin): bool
    {
        return $this->deliveries->hasJustAnswered($subject)
            || $origin->filter($this->deliveries->isClosingReply(?, $words))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasSentIn(string $subject): bool
    {
        return $this->deliveries->hasAnswered($subject);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionAnsweredBy(HookCall $call, RunOrigin $origin): Option
    {
        $run = new Some($origin);

        return $this->closingWordsOf($call, $run)
            ->filter(fn (string $words): bool => ! $this->onlyCloseReply($words, $origin->subject, $run))
            ->flatMap(static fn (): Option => InboxSubject::inboxIdOf($origin->subject))
            ->flatMap($this->questionFor($origin, ?));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionFor(RunOrigin $origin, string $chatInboxId): Option
    {
        return $this->runs->newestPromptOf($origin)
            ->map(static fn (DriverRunHookCallResource $call): string => $call->promptText())
            ->filterNot(fn (string $prompt): bool => $this->prompts->isTyped($prompt, $origin->actorId))
            ->map(static fn (string $prompt): ChatPrompt => new ChatPrompt($prompt, $origin->actorId, $chatInboxId))
            ->flatMap($this->questionStartedBy(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function questionStartedBy(ChatPrompt $prompt): Option
    {
        $givenMessageIds = MessageTextWriter::messageIdsIn($prompt->prompt);
        $filters = $this->startingMessages($prompt->actorId, $givenMessageIds);

        $questions = $this->inboxes->findMessages($filters)->values()->filter(
            static fn (MessageContract $message): bool => $message->actorId !== $prompt->actorId
                && $message->inboxId !== $prompt->chatInboxId
                && $message->quotedMessage()->isEmpty(),
        );

        $isGiven = $givenMessageIds !== [];

        return Option::fromValue($questions->last())
            ->filter(fn (MessageContract $question): bool => $isGiven || ! $this->outsiders->isIn($question->inboxId))
            ->filterNot($this->isWorkLine(?, $prompt->actorId));
    }

    /**
     * Whether the message, which answers nothing, is what a child of the actor wrote on the way: it asks for nothing, so
     * nothing answers it.
     *
     * @param  MessageContract  $message
     * @param  string  $actorId
     * @return bool
     */
    private function isWorkLine(MessageContract $message, string $actorId): bool
    {
        if ($message->requestsAnswer) {
            return false;
        }

        return AgentAssignment::query()
            ->forInbox($message->inboxId)
            ->forChildActor($message->actorId)
            ->forParentActor($actorId)
            ->exists();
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
        $filters = MessageFilters::all()->withQuoteAndFiles();

        if ($givenMessageIds !== []) {
            return $filters->only($givenMessageIds);
        }

        return $filters->withoutNarration()->newestSeenPerInboxOf($this->actors->actorOf($actorId))->last(1);
    }
}
