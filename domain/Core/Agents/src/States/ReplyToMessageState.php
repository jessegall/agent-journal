<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\RunTextLog;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Contracts\TurnQuestionReader;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Inboxes\Attributes\WritesMessage;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\TaggedReply;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Generator;
use Override;

/**
 * The answer an agent owes at the end of a turn. One to a user's message refuses the stop of a turn elsewhere that took
 * it and leaves it open. One to a message of an agent that needs an answer refuses that stop once, and then gets one turn
 * more. One to any other message of an agent ends with the turn in which it was taken.
 */
#[State(Actor::class, 'agents.reply_to_message', uniqueBy: new Some(['inboxId', 'messageId']))]
final class ReplyToMessageState extends OwedReplyState implements ToolRuleSource
{
    /**
     * Whether a stop that was refused already closed with words that answer the message, so the turn goes on with it
     * answered.
     */
    public bool $isAnsweredAtStop = false;

    /**
     * Whether the end of a turn named the message of an agent that needs an answer.
     */
    public bool $isNamed = false;

    /**
     * Whether a stop that only said there is nothing to add was refused, which happens once.
     */
    public bool $isAskedForWords = false;

    /**
     * Whether the agent gets the message once more, in a turn of its own.
     */
    public bool $isGivenAgain = false;

    /**
     * Whether the two values below were read, which happens once, as a message never changes its writer.
     */
    public bool $isWriterRead = false;

    /**
     * Whether a user wrote the message.
     */
    public bool $isOfUser = false;

    /**
     * Whether an agent of this journal wrote it and needs the answer to go on.
     */
    public bool $isAnswerNeeded = false;

    public function __construct(
        private readonly TaggedReply $replies,
        private readonly TurnQuestionReader $questions,
        private readonly RunTextLog $texts,
        InboxesApi $inboxes,
        ReplyTriggerResolver $triggers,
        WalkedAgentReader $walked,
        ActorResolver $actors,
        private readonly ToolIndex $tools,
    ) {
        parent::__construct($inboxes, $triggers, $walked, $actors);
    }

    // ----------[ Hooks ]----------

    /**
     * Ends the debt to an agent whose message was taken before this prompt. Its turn is over, also when another state let
     * the agent stop before this one was asked, such as a wait for a process.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Override]
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        $this->isAnsweredAtStop = false;
        $this->isDone = $this->isTaken
            && ! $this->isCovered
            && ! $this->isGivenBy($call)
            && ! $this->isReplyRequired();

        return parent::onPromptSubmitted($call);
    }

    /**
     * Refuses once a stop that would answer the message with words that say nothing.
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
        if ($this->isAnsweredByClosingWords($call)) {
            yield new OnDelivery(static fn (): array => [], otherwise: new Some($this->noteAnswered(...)));
        }

        if ($this->isLeftOpenBy($call)) {
            if ($this->isNamed) {
                yield new OnDelivery($this->giveAgain(...));

                return;
            }

            if (! $this->isFollowed) {
                $refusal = $this->refusalOf('agents.prompts.reply_elsewhere_before_stop');

                yield $refusal;
                yield new OnDelivery($this->noteNamed(...), new Some($refusal));
            }
        }

        if ($this->isAnsweredWithNothing($call)) {
            $refusal = $this->refusalOf('agents.prompts.reply_before_stop');

            yield $refusal;
            yield new OnDelivery($this->noteAskedForWords(...), new Some($refusal));

            return;
        }

        if (! $this->isCovered && ! $this->isReplyRequired()) {
            yield new OnDelivery($this->endWithTurn(...));
        }
    }

    // ----------[ Getters ]----------

    /**
     * Refuses a second answer to the message once the words that closed the turn answered it; an answer to a newer
     * one, or to none, goes through.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        if (! $this->isAnsweredAtStop) {
            return [];
        }

        $condition = ToolConditionData::ofJournalTools($this->tools->namesWith(WritesMessage::class))
            ->onlyGiven([$this->messageId]);

        return [ToolRuleData::deny($condition, __('agents.prompts.reply_already_given', ['number' => $this->number]))];
    }

    // ----------[ Internals ]----------

    /**
     * Whether the stop closes with words for the newest message of its own inbox, which the agent took.
     */
    private function isAnsweredByClosingWords(HookCall $call): bool
    {
        $words = trim((string) $call->closingWords());

        return $words !== ''
            && ! TurnReply::saysNothingNew($words)
            && ! $this->isCovered
            && ! $this->isFollowed
            && $this->hasTakenMessage()
            && ! $this->worksElsewhere();
    }

    /**
     * Notes that the closing words answered the message.
     *
     * @return list<never>
     */
    private function noteAnswered(): array
    {
        $this->isAnsweredAtStop = true;

        return [];
    }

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
     * Whether the turn closes with only that it has nothing to add, where the answer is owed, and wrote no other words.
     */
    private function isAnsweredWithNothing(HookCall $call): bool
    {
        return ! $this->isAskedForWords
            && ! $this->isCovered
            && ! $this->isFollowed
            && TurnReply::saysNothingNew((string) $call->closingWords())
            && $this->isReplyRequired()
            && $this->hasTakenMessage()
            && (! $this->worksElsewhere() || $this->isRepliedToWith($call))
            && ! $this->hasWrittenWords();
    }

    /**
     * Whether the running turn wrote words that can be the answer.
     */
    private function hasWrittenWords(): bool
    {
        return $this->walked->openRunOf($this->actorId)
            ->filter(fn (DriverRunContract $open): bool => $this->texts->textsOf($open->origin()) !== [])
            ->isDefined();
    }

    /**
     * Whether the closing words of the running turn in a terminal go to this message as its answer.
     */
    private function isRepliedToWith(HookCall $call): bool
    {
        return $this->walked->openRunOf($this->actorId)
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
        $run = $this->walked->openRunOf($this->actorId);

        return $run->filter(static fn (DriverRunContract $open): bool => $open->subject !== $subject)->isDefined();
    }

    /**
     * Whether the closing words hold a reply command for the message, which is written as its answer after the stop.
     */
    private function isNamedInClosingWordsOf(HookCall $call): bool
    {
        $replies = $this->replies->textOf((string) $call->closingWords())->replies;

        return array_any($replies, fn (TaggedReplyBody $reply): bool => $reply->answers($this->messageId));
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
        $this->readWriter();

        return $this->isOfUser;
    }

    /**
     * Whether an agent of this journal wrote the message and needs the answer to go on.
     */
    private function isReplyRequested(): bool
    {
        $this->readWriter();

        return $this->isAnswerNeeded;
    }

    /**
     * Keeps who wrote the message and whether the answer is needed, so each later stop and prompt asks nothing for it.
     */
    private function readWriter(): void
    {
        if ($this->isWriterRead) {
            return;
        }

        foreach ($this->owedMessage() as $message) {
            $this->isWriterRead = true;
            $this->isOfUser = $this->triggers->isUser($message->actorId);
            $this->isAnswerNeeded = $message->requestsAnswer && $this->triggers->isFromHere($message->actorId);
        }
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
     * Notes that the agent was asked for its answer in words.
     *
     * @return list<never>
     */
    private function noteAskedForWords(): array
    {
        $this->isAskedForWords = true;

        return [];
    }

    /**
     * Has the agent get the message once more, after which the debt ends with the turn that has it.
     *
     * @return Generator<mixed, DeliverMessage>
     */
    private function giveAgain(): Generator
    {
        $this->isGivenAgain = true;

        $reply = new ReplyToMessage($this->actorId, $this->inboxId, $this->messageId, isOwed: true);

        yield new DeliverMessage($reply);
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
