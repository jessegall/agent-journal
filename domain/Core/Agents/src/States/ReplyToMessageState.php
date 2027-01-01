<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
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
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Contracts\TurnQuestionReader;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Enums\RequiredAction;
use Domain\Core\Agents\Events\RequiredGoalsChanged;
use Domain\Core\Agents\Events\UnansweredStopsPassed;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Messages\RequiredGoalWriter;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Inboxes\Attributes\WritesMessage;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Contracts\TaggedReply;
use Domain\Core\Inboxes\Dto\TaggedReplyBody;
use Generator;
use Override;

/**
 * The answer an agent owes at the end of a turn. One to a user's message, or to a message that needs an answer of an
 * agent above or below it, is a required goal. One that any other agent needs refuses one stop. One to any other
 * message of an agent ends with the turn in which it was taken.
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
     * Whether the one stop an answer to an agent of another family gets was refused.
     */
    public bool $isRefusedOnce = false;

    /**
     * Whether the message came while the agent was in a turn, so it did not begin the turn that has it.
     */
    public bool $isCounted = false;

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

    /**
     * Whether the agent that wrote it is above or below this one.
     */
    public bool $isFromFamily = false;

    public function __construct(
        private readonly TaggedReply $replies,
        private readonly TurnQuestionReader $questions,
        private readonly RunTextLog $texts,
        InboxesApi $inboxes,
        ReplyTriggerResolver $triggers,
        WalkedAgentReader $walked,
        ActorResolver $actors,
        private readonly ToolIndex $tools,
        RequiredGoals $required,
        RequiredGoalWriter $writer,
        private readonly OutsideHoldReader $holds,
    ) {
        parent::__construct($inboxes, $triggers, $walked, $actors, $required, $writer);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requiredGoals(Option $stop = new None()): array
    {
        if ($this->isDone || $this->isCovered || $this->isFollowed || $this->isAnsweredAtStop) {
            return [];
        }

        if (! $this->isReplyADuty() || $this->holds->isInOutsideTurn($this->actorId)) {
            return [];
        }

        // Reads are kept as they are reported, so what an agent owes costs no query for each open message.
        if (! $this->isTaken) {
            return [];
        }

        foreach ($stop as $call) {
            if (! $this->isOwedAt($call)) {
                return [];
            }
        }

        return [$this->dutyItem()];
    }

    // ----------[ Lifecycle ]----------

    /**
     * Notes who wrote the message and whether the answer is needed, for who read the message already.
     */
    public function noteWriter(MessageHeader $message): void
    {
        $this->isWriterRead = true;
        $this->isOfUser = $this->triggers->isUser($message->actorId);
        $this->isAnswerNeeded = $message->requestsAnswer && $this->triggers->isFromHere($message->actorId);

        $this->isFromFamily = $this->isAnswerNeeded && ! $this->isOfUser
            && $this->triggers->isFamily($message->actorId, $this->actorId);
    }

    /**
     * Keeps whether the agent took the message already, and who wrote it.
     *
     * @return list<never>
     */
    #[Override]
    public function onEnter(): array
    {
        parent::onEnter();

        $this->readWriter();

        return [];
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
     * Keeps the agent working while the message it must answer leads and has no answer; any other debt to an agent ends
     * with its turn.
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

        if (! $this->isFollowed && $this->isOwedAt($call)) {
            $refusals = $this->isReplyADuty() ? $this->refuseForMessage($call) : $this->refuseOnceThenGiveUp();

            yield from $refusals;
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

        $names = $this->tools->namesWith(WritesMessage::class);

        if ($names === []) {
            return [];
        }

        $condition = ToolConditionData::ofJournalTools($names)->onlyGiven([$this->messageId]);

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
     * @return list<RequiredGoalsChanged>
     */
    private function noteAnswered(): array
    {
        $this->isAnsweredAtStop = true;

        return [new RequiredGoalsChanged($this->actorId)];
    }

    /**
     * Whether a stop leaves the message without the answer it needs.
     */
    private function isOwedAt(HookCall $call): bool
    {
        return $this->isLeftOpenBy($call) || $this->isAnsweredWithNothing($call);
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
        return ! $this->isCovered
            && ! $this->isFollowed
            && $this->isWordless((string) $call->closingWords())
            && $this->isReplyRequired()
            && $this->hasTakenMessage()
            && (! $this->worksElsewhere() || $this->isRepliedToWith($call))
            && ! $this->hasWrittenWords();
    }

    /**
     * Whether the closing words say nothing: that there is nothing to add, or none at all in the agent's own chat.
     */
    private function isWordless(string $words): bool
    {
        if (TurnReply::saysNothingNew($words)) {
            return true;
        }

        return blank($words) && ! $this->worksElsewhere();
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
     * an answer.
     */
    private function isReplyRequired(): bool
    {
        return $this->isOwedToUser() || $this->isReplyRequested();
    }

    /**
     * Whether the answer is a required goal: one a user waits for, or an agent above or below this one.
     */
    private function isReplyADuty(): bool
    {
        if ($this->isOwedToUser()) {
            return true;
        }

        return $this->isReplyRequested() && $this->isFromFamily;
    }

    /**
     * The duty to answer the message.
     */
    private function dutyItem(): RequiredGoalItem
    {
        return new RequiredGoalItem(
            $this->inboxId,
            $this->messageId,
            RequiredAction::Answer,
            isCounted: $this->isCounted,
        );
    }

    /**
     * The one refusal of a stop for an answer an agent of another family asked for; the stop after it ends the debt and
     * gives that agent a line.
     *
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    private function refuseOnceThenGiveUp(): Generator
    {
        if ($this->isRefusedOnce) {
            yield new OnDelivery($this->giveUp(...));

            return;
        }

        foreach ($this->writer->subjectOf($this->dutyItem()) as $subject) {
            $refusal = StateResponse::deny($this->writer->beforeStop($subject));

            yield $refusal;
            yield new OnDelivery($this->noteRefused(...), new Some($refusal));
        }
    }

    /**
     * Ends the debt as the turn ends without the answer, and says so to the one who asked.
     *
     * @return list<UnansweredStopsPassed>
     */
    private function giveUp(): array
    {
        $this->isDone = true;

        $passed = [];

        foreach ($this->writer->subjectOf($this->dutyItem()) as $subject) {
            $passed[] = new UnansweredStopsPassed(
                $this->actorId,
                $subject->writerId,
                $subject->chat,
                RequiredAction::Answer,
                "unanswered:{$this->messageId}:{$subject->writerId}",
                $this->messageId,
            );
        }

        return $passed;
    }

    /**
     * Notes that the agent was shown the one refusal.
     *
     * @return list<never>
     */
    private function noteRefused(): array
    {
        $this->isRefusedOnce = true;

        return [];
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
            $this->noteWriter($message);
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
