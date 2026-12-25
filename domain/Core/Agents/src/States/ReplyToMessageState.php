<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Contracts\TurnQuestionReader;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\TaggedReply;
use Generator;
use Override;

/**
 * The answer an agent owes at the end of a turn. One to a user's message refuses the stop of a turn elsewhere that took
 * it and leaves it open. One to a message of an agent that needs an answer refuses that stop once, and then gets one turn
 * more. One to any other message of an agent ends with the turn in which it was taken.
 */
#[State(Actor::class, 'agents.reply_to_message', uniqueBy: new Some(['inboxId', 'messageId']))]
final class ReplyToMessageState extends OwedReplyState
{
    /**
     * Whether the end of a turn named the message of an agent that needs an answer.
     */
    public bool $isNamed = false;

    /**
     * Whether the agent gets the message once more, in a turn of its own.
     */
    public bool $isGivenAgain = false;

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
            && ! $this->isReplyRequired();

        return parent::onPromptSubmitted($call);
    }

    /**
     * Keeps the agent working while a user's message that this turn leaves open has no answer; of several only the newest.
     * One of an agent that needs an answer does so once, and comes back in a turn of its own when the agent stops all
     * the same. Any other debt to an agent ends with the turn in which its message was taken.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $isLeftOpen = $this->isLeftOpenBy($call);

        if ($isLeftOpen && $this->isNamed) {
            yield new OnDelivery($this->giveAgain(...));

            return;
        }

        if ($isLeftOpen && ! $this->isFollowed) {
            $refusal = $this->refusalOf('agents.prompts.reply_elsewhere_before_stop');

            yield $refusal;
            yield new OnDelivery($this->noteNamed(...), new Some($refusal));
        }

        if (! $this->isCovered && ! $this->isReplyRequired()) {
            yield new OnDelivery($this->endWithTurn(...));
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the turn ends in another inbox without the required answer to this message, which the agent took.
     */
    private function isLeftOpenBy(HookCall $call): bool
    {
        return ! $this->isCovered
            && $this->worksElsewhere()
            && $this->isReplyRequired()
            && $this->hasTakenMessage()
            && ! $this->isNamedInClosingWordsOf($call)
            && ! $this->isRepliedToWith($call);
    }

    /**
     * Whether the closing words of the running turn in a terminal go to this message as its answer.
     */
    private function isRepliedToWith(HookCall $call): bool
    {
        return $this->runs->findFirst(DriverRunFilters::byActors($this->actorId)->open())
            ->filter(static fn (DriverRunContract $open): bool => $open->type->is(DriverRunType::Terminal))
            ->map(static fn (DriverRunContract $open): RunOrigin => $open->origin())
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
        $run = $this->runs->findFirst(DriverRunFilters::byActors($this->actorId)->open());

        return $run->filter(static fn (DriverRunContract $open): bool => $open->subject !== $subject)->isDefined();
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
     * Whether the message is one the agent may not leave without an answer: one of a user, or one of an agent that needs
     * an answer, until the agent gets that one again.
     */
    private function isReplyRequired(): bool
    {
        return $this->isOwedToUser() || (! $this->isGivenAgain && $this->isReplyRequested());
    }

    /**
     * Whether a user wrote the message.
     */
    private function isOwedToUser(): bool
    {
        return $this->owedMessage()
            ->filter(fn (MessageContract $message): bool => $this->triggers->isUser($message->actorId))
            ->isDefined();
    }

    /**
     * Whether an agent of this journal wrote the message and needs the answer to go on.
     */
    private function isReplyRequested(): bool
    {
        return $this->owedMessage()
            ->filter(static fn (MessageContract $message): bool => $message->requestsAnswer)
            ->filter(fn (MessageContract $message): bool => $this->triggers->isFromHere($message->actorId))
            ->isDefined();
    }

    /**
     * The message the agent owes an answer; none once it was deleted.
     *
     * @return Option<MessageContract>
     */
    private function owedMessage(): Option
    {
        return $this->inboxes->findMessageById($this->messageId);
    }

    /**
     * Notes that the end of the turn named the message, when only one refusal is given for it.
     *
     * @return list<never>
     */
    private function noteNamed(): array
    {
        $this->isNamed = ! $this->isOwedToUser();

        return [];
    }

    /**
     * Has the agent get the message once more, after which the debt ends with the turn that has it.
     *
     * @return Generator<mixed, ReplyToMessage>
     */
    private function giveAgain(): Generator
    {
        $this->isGivenAgain = true;

        yield new ReplyToMessage($this->actorId, $this->inboxId, $this->messageId, isOwed: true);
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
