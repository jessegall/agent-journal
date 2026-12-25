<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Contracts\TurnQuestionReader;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Contracts\TaggedReply;
use Generator;
use Override;

/**
 * The answer an agent owes at the end of a turn. One to a user's message refuses the stop of a turn elsewhere that took it
 * and leaves it open; one to an agent's message ends with the turn in which it was taken.
 */
#[State(Actor::class, 'agents.reply_to_message', uniqueBy: new Some(['inboxId', 'messageId']))]
final class ReplyToMessageState extends OwedReplyState
{
    public function __construct(
        private readonly DriverRunStore $runs,
        private readonly TaggedReply $replies,
        private readonly TurnQuestionReader $questions,
        InboxesApi $inboxes,
        ReplyTriggerResolver $triggers,
        ActorResolver $actors,
    ) {
        parent::__construct($inboxes, $triggers, $actors);
    }

    // ----------[ Hooks ]----------

    /**
     * Ends the debt to an agent whose message was taken before this prompt. Its turn is over, also when another state let
     * the agent stop before this one was asked, such as a wait for a process.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    #[Override]
    public function onPromptSubmitted(HookCall $call): array
    {
        $this->isDone = $this->isTaken
            && ! $this->isCovered
            && ! $this->isGivenBy($call)
            && ! $this->isOwedToUser();

        return parent::onPromptSubmitted($call);
    }

    /**
     * Keeps the agent working while a user's message that this turn leaves open has no answer; of several only the newest.
     * The debt to an agent ends with the turn in which its message was taken.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if (! $this->isFollowed && $this->isLeftOpenBy($call)) {
            yield $this->refusalOf('agents.prompts.reply_elsewhere_before_stop');
        }

        if (! $this->isCovered && ! $this->isOwedToUser()) {
            yield new OnDelivery($this->endWithTurn(...));
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the turn ends in another inbox without an answer to this message of a user, which the agent took.
     */
    private function isLeftOpenBy(HookCall $call): bool
    {
        return ! $this->isCovered
            && $this->worksElsewhere()
            && $this->isOwedToUser()
            && $this->hasTakenMessage()
            && ! $this->isNamedInClosingWordsOf($call)
            && ! $this->isRepliedToWith($call);
    }

    /**
     * Whether the closing words of the running turn in a terminal go to this message as its answer.
     */
    private function isRepliedToWith(HookCall $call): bool
    {
        return $this->runs->openRunOfActor($this->actorId)
            ->filter(static fn (DriverRun $open): bool => $open->type->is(DriverRunType::Terminal))
            ->map(static fn (DriverRun $open): RunOrigin => $open->origin())
            ->flatMap($this->questions->questionAnsweredBy($call, ?))
            ->filter(fn (MessageContract $question): bool => $question->id === $this->messageId)
            ->isDefined();
    }

    /**
     * Whether the agent's running turn is in another inbox, so its closing words are no answer in this one.
     */
    private function worksElsewhere(): bool
    {
        $subject = InboxSubject::of($this->inboxId);
        $run = $this->runs->openRunOfActor($this->actorId);

        return $run->filter(static fn (DriverRun $open): bool => $open->subject !== $subject)->isDefined();
    }

    /**
     * Whether the closing words hold a reply command for the message, which is written as its answer after the stop.
     */
    private function isNamedInClosingWordsOf(HookCall $call): bool
    {
        $replies = $this->replies->textOf((string) $call->closingWords())->replies;

        return in_array($this->messageId, array_column($replies, 'messageId'), true);
    }

    /**
     * Whether a user wrote the message.
     */
    private function isOwedToUser(): bool
    {
        $filters = MessageFilters::inInbox($this->inboxId)->only($this->messageId);
        $headers = $this->inboxes->findMessages($filters, new MessageHeaders());

        return $headers->contains(fn (MessageHeader $message): bool => $this->triggers->isUser($message->actorId));
    }

    /**
     * Ends the debt of a message the agent took, as its turn is over.
     *
     * @return list<never>
     */
    private function endWithTurn(): array
    {
        $this->isDone = $this->hasTakenMessage();

        return [];
    }
}
