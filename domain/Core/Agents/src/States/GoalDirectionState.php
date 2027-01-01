<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolTextSource;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HookRoom;
use App\Engine\States\OnDelivery;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\Contracts\GoalList;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Dto\RequiredSubject;
use Domain\Core\Agents\Enums\RequiredAction;
use Domain\Core\Agents\Events\RequiredGoalsChanged;
use Domain\Core\Agents\Events\RequiredStopRefused;
use Domain\Core\Agents\Events\UnansweredStopsPassed;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Messages\RequiredGoalWriter;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Domain\Core\Inboxes\Events\MessageCreated;
use Generator;
use Illuminate\Support\Str;
use Override;

/**
 * Directs an agent to the one required goal that leads, counts the tools it uses before that one and the stops refused
 * for it, and sends it back to its work after the last.
 */
#[State(Actor::class, 'agents.goal_direction', uniqueBy: new Some([]))]
final class GoalDirectionState extends ActorState implements ToolTextSource, ToolUseCounter
{
    /**
     * From how few tool uses left the agent is reminded of them.
     */
    private const int USES_LEFT_TOLD = 2;

    /**
     * The duty that leads.
     *
     * @var Option<string>
     */
    public Option $lead;

    /**
     * The inbox of the duty that leads.
     *
     * @var Option<string>
     */
    public Option $leadInbox;

    /**
     * The tools counted for each duty, by its inbox, so a newer message there does not start again.
     *
     * @var array<string, int>
     */
    public array $spent = [];

    /**
     * The duties that wait behind the one that leads, whose messages the agent is given again once they lead.
     *
     * @var list<string>
     */
    public array $queued = [];

    /**
     * The duties the agent was directed to in this context.
     *
     * @var list<string>
     */
    public array $given = [];

    /**
     * The chats where a duty waits because its work is paused, whose count is kept.
     *
     * @var list<string>
     */
    public array $pausedInboxes = [];

    /**
     * Whether the agent lost its context, so the message of the next duty is given with it.
     */
    public bool $isBodyOwed = false;

    /**
     * The direction the agent did not read yet.
     *
     * @var Option<string>
     */
    public Option $pending;

    /**
     * The name of the direction that waits, which no other one has.
     *
     * @var Option<string>
     */
    public Option $pendingKey;

    /**
     * Whether the agent was shown the duty that leads, from when on its tools are counted.
     */
    public bool $isPresented = false;

    /**
     * Whether the tools before the duty that leads are counted.
     */
    public bool $isCounted = false;

    /**
     * The count at which the agent was last told of the tool uses it has left; below zero before the first time.
     */
    public int $notifiedAtToolUses = -1;

    /**
     * Why a tool is refused once the uses for the duty are spent.
     *
     * @var Option<string>
     */
    public Option $refusal;

    /**
     * How many stops in a row were refused for a required goal.
     */
    public int $refusedStops = 0;

    /**
     * How often a stop was refused for the duty that leads, since the agent worked or somebody wrote.
     */
    public int $dutyRefusals = 0;

    /**
     * Whether whoever waits was told that the turn ended without them.
     */
    public bool $isNoticed = false;

    /**
     * The work whose brief the agent was given whole in this context.
     *
     * @var list<string>
     */
    public array $seenBriefs = [];

    /**
     * The work whose brief is in the direction that was not read yet.
     *
     * @var Option<string>
     */
    public Option $pendingBrief;

    /**
     * The briefs too long to give that the agent was told to read: the tool that reads each and the record it is given.
     *
     * @var array<string, array{tool: string, recordId: string}>
     */
    public array $unreadBriefs = [];

    public function __construct(
        private readonly RequiredGoals $required,
        private readonly RequiredGoalWriter $writer,
        private readonly GoalList $goals,
        private readonly Settings $settings,
        private readonly OutsideHoldReader $holds,
    ) {
        $this->lead = new None();
        $this->leadInbox = new None();
        $this->pending = new None();
        $this->pendingKey = new None();
        $this->refusal = new None();
        $this->pendingBrief = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        foreach ($this->refusal as $refusal) {
            return [new ToolUseCountdown($this, $this->limit(), $refusal)];
        }

        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->refusedStops += $incoming->refusedStops;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->lead->isEmpty()
            && $this->pending->isEmpty()
            && $this->refusedStops === 0
            && ! $this->isBodyOwed
            && $this->seenBriefs === []
            && $this->unreadBriefs === []
            && $this->pausedInboxes === [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isCounting(): bool
    {
        return $this->lead->isDefined() && $this->isPresented && $this->isCounted;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countedToolUses(): int
    {
        foreach ($this->leadInbox as $inboxId) {
            if (isset($this->spent[$inboxId])) {
                return $this->spent[$inboxId];
            }
        }

        return 0;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function countToolUse(): void
    {
        foreach ($this->leadInbox as $inboxId) {
            $this->spent[$inboxId] = $this->countedToolUses() + 1;
        }
    }

    /**
     * {@inheritDoc}
     *
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $rules = [];

        foreach ($this->pending as $line) {
            foreach ($this->pendingKey as $key) {
                $rules[] = ToolRuleData::text($key, $line);
            }
        }

        return $rules;
    }

    /**
     * {@inheritDoc}
     *
     * @return list<never>
     */
    #[Override]
    public function releaseTexts(array $keys): array
    {
        foreach ($this->pendingKey as $key) {
            if (in_array($key, $keys, true)) {
                $this->present();
            }
        }

        return [];
    }

    // ----------[ Lifecycle ]----------

    /**
     * Works out what leads once the state is on the stack.
     *
     * @return list<never>
     */
    #[Override]
    public function onEnter(): array
    {
        $this->resolve();

        return [];
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the direction with the prompt.
     *
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(): Generator
    {
        foreach ($this->pending as $line) {
            yield new ContextLine($line);
            yield new OnDelivery($this->presentNow(...));
        }
    }

    /**
     * Forgets what the agent was shown, as a new or compacted context holds none of it.
     *
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(): Generator
    {
        $this->given = [];
        $this->seenBriefs = [];
        $this->unreadBriefs = [];
        $this->lead = new None();
        $this->pending = new None();
        $this->pendingBrief = new None();
        $this->isPresented = false;
        $this->isBodyOwed = true;

        yield new RequiredGoalsChanged($this->actorId);
    }

    /**
     * Lets stops be refused again, as the agent went on.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        $this->goOn();

        if ($call->isWork()) {
            $this->dutyRefusals = 0;
        }

        return [];
    }

    /**
     * Notes the brief an overview gave whole, and reminds the agent when its uses run out.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        if (self::isToolCall($call, ReadOverviewTool::NAME)) {
            $this->noteOverview();
        }

        $this->noteReadBriefs($call);

        $left = max(0, $this->limit() - $this->countedToolUses());

        if ($this->isCounting() && $left <= self::USES_LEFT_TOLD && $this->noteCount()) {
            foreach ($this->leadingSubject() as $subject) {
                yield new ContextLine($this->writer->usesLeft($subject, $left));
            }
        }
    }

    /**
     * Notifies whoever waits once the turn ends after every refusal was given.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $stop = $this->required->atStop($this->actorId, $call);

        if ($this->isNoticed || $stop->isQuiet || ! $stop->isSpent() || $stop->items === []) {
            return;
        }

        yield new OnDelivery(fn (): Generator => $this->notice($stop->items));
    }

    // ----------[ Events ]----------

    /**
     * Works out what leads now.
     *
     * @param  RequiredGoalsChanged  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onRequiredGoalsChanged(RequiredGoalsChanged $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        $released = $this->pausedInboxes;

        $this->resolve();

        // Work that goes on after a pause wakes the agent with the direction, which then waits no longer.
        foreach ($this->leadInbox->filter(in_array(?, $released, true)) as $inboxId) {
            foreach ($this->pending as $line) {
                $this->present();

                yield new WakeLine("goal-goes-on:{$inboxId}", $line);
            }
        }
    }

    /**
     * Counts a refused stop, which also named the duty that leads.
     *
     * @param  RequiredStopRefused  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onRequiredStopRefused(RequiredStopRefused $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->refusedStops++;
            $this->dutyRefusals++;
        }

        return [];
    }

    /**
     * Lets stops be refused again once somebody else wrote to the agent.
     *
     * @param  MessageCreated  $event
     * @return list<never>
     */
    #[ForActor('readerActorIds')]
    public function onMessageCreated(MessageCreated $event): array
    {
        if ($event->writerId !== $this->actorId) {
            $this->dutyRefusals = 0;

            $this->goOn();
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Makes the oldest duty the one that leads, or sends the agent back to its work when none is left.
     */
    private function resolve(): void
    {
        $held = $this->required->withPausedOf($this->actorId);
        $items = array_values(array_filter($held, self::isOwed(...)));

        $this->pausedInboxes = array_values(array_map(self::inboxOf(...), array_filter($held, self::isPaused(...))));

        // What rests during a turn on words from outside is not let go: it is given again, whole, after that turn.
        if ($items === [] && $this->isHoldingOn() && $this->holds->isInOutsideTurn($this->actorId)) {
            $this->lead = new None();
            $this->pending = new None();
            $this->isPresented = false;
            $this->isBodyOwed = true;

            return;
        }

        if ($items === [] && $this->pausedInboxes !== []) {
            $this->rest();

            return;
        }

        if ($items === []) {
            $this->clear();

            return;
        }

        $first = $items[0];
        $inboxIds = array_map(static fn (RequiredGoalItem $item): string => $item->inboxId, $items);
        $keys = array_map(static fn (RequiredGoalItem $item): string => $item->key(), $items);

        $this->spent = array_intersect_key($this->spent, array_flip([...$inboxIds, ...$this->pausedInboxes]));

        $this->spent[$first->inboxId] ??= $first->usedToolUses;

        $wasQueued = in_array($first->key(), $this->queued, true);

        $this->queued = array_slice($keys, 1);

        if ($this->lead->isSameAs(new Some($first->key()))) {
            return;
        }

        foreach ($this->writer->subjectOf($first) as $subject) {
            $this->direct($subject, $wasQueued || $this->isBodyOwed);

            return;
        }

        // Nothing to say about the duty, such as a chat that is going: it leads no more.
        $this->clear();
    }

    /**
     * Whether the duty is due now.
     */
    private static function isOwed(RequiredGoalItem $item): bool
    {
        return ! $item->isPaused;
    }

    /**
     * Whether the duty waits because its work is paused.
     */
    private static function isPaused(RequiredGoalItem $item): bool
    {
        return $item->isPaused;
    }

    /**
     * The inbox of the duty.
     */
    private static function inboxOf(RequiredGoalItem $item): string
    {
        return $item->inboxId;
    }

    /**
     * Whether a duty leads, or the text of one is still to be given.
     */
    private function isHoldingOn(): bool
    {
        return $this->lead->isDefined() || $this->isBodyOwed;
    }

    /**
     * Directs the agent to the duty of the subject.
     */
    private function direct(RequiredSubject $subject, bool $isBodyWanted): void
    {
        $item = $subject->item;

        $this->lead = new Some($item->key());
        $this->leadInbox = new Some($item->inboxId);
        $this->isCounted = $item->isCounted;
        $this->refusal = new Some($this->writer->first($subject));
        $this->isPresented = false;
        $this->isBodyOwed = false;
        $this->dutyRefusals = 0;
        $this->pendingBrief = new None();
        $this->notifiedAtToolUses = -1;

        $this->say($this->lineFor($subject, $isBodyWanted));
    }

    /**
     * The direction to the duty of the subject: short for one the agent had already and needs no message of.
     */
    private function lineFor(RequiredSubject $subject, bool $isBodyWanted): string
    {
        $left = max(0, $this->limit() - $this->countedToolUses());

        if ($this->isGivenAlready($subject->item) && ! $isBodyWanted) {
            return $this->writer->again($subject, $left);
        }

        // A report is quoted to the agent with its whole text, so the direction never repeats it.
        $withBody = $isBodyWanted && $subject->item->action->is(RequiredAction::Answer);

        return $this->writer->direction($subject, $left, Option::when($withBody, fn (): string => $this->actorId));
    }

    /**
     * Whether the agent was directed to the duty before.
     */
    private function isGivenAlready(RequiredGoalItem $item): bool
    {
        return in_array($item->key(), $this->given, true);
    }

    /**
     * Says nothing while each duty waits for its paused work, and keeps what was spent and shown.
     */
    private function rest(): void
    {
        $this->lead = new None();
        $this->leadInbox = new None();
        $this->refusal = new None();
        $this->pending = new None();
        $this->pendingBrief = new None();
        $this->isPresented = false;
        $this->refusedStops = 0;
    }

    /**
     * Lets go of the duties, and sends the agent back to the work that leads when it had one.
     */
    private function clear(): void
    {
        $hadDuty = $this->lead->isDefined();

        $this->lead = new None();
        $this->leadInbox = new None();
        $this->refusal = new None();
        $this->spent = [];
        $this->queued = [];
        $this->given = [];
        $this->refusedStops = 0;
        $this->isNoticed = false;
        $this->isPresented = false;
        $this->isBodyOwed = false;

        if (! $hadDuty) {
            return;
        }

        $this->pending = new None();
        $this->pendingBrief = new None();

        foreach ($this->goals->atStop($this->actorId)->lead as $goal) {
            $this->sendBackTo($goal);
        }
    }

    /**
     * Sends the agent back to the goal: by name when it was given the brief, else with the whole brief.
     */
    private function sendBackTo(GoalItem $goal): void
    {
        $name = $goal->label->getOrElse($goal->name);

        $briefs = $this->holds->isInOutsideTurn($this->actorId) ? new None() : $goal->brief;

        foreach ($briefs as $brief) {
            $key = self::briefKey($goal->record, $brief);

            if (! in_array($key, $this->seenBriefs, true)) {
                $this->giveBrief($goal, $name, $key, $brief);

                return;
            }
        }

        $this->say(__('agents.prompts.goal_continue', ['name' => $name]));
    }

    /**
     * Gives the work with its whole brief. One too long for an answer is not given: the agent is told how to read it, and
     * it counts as unread.
     */
    private function giveBrief(GoalItem $goal, string $name, string $key, string $brief): void
    {
        $values = [
            'name' => $name,
            'record' => $goal->record->toText(),
        ];

        if (Str::length($brief) > HookRoom::CHARACTER_LIMIT) {
            foreach ($goal->readBrief as $how) {
                $this->noteUnread($goal, $key);

                $this->say(__('agents.prompts.goal_now_work', [
                    ...$values,
                    'brief' => $how,
                ]));

                return;
            }
        }

        $this->pendingBrief = new Some($key);

        $this->say(__('agents.prompts.goal_now_work', [
            ...$values,
            'brief' => $brief,
        ]));
    }

    /**
     * Keeps which call reads the brief that was not given.
     */
    private function noteUnread(GoalItem $goal, string $key): void
    {
        foreach ($goal->readingTool as $tool) {
            $this->unreadBriefs[$key] = [
                'tool' => $tool,
                'recordId' => $goal->record->id,
            ];
        }
    }

    /**
     * Counts a brief as read once the call read its record whole.
     */
    private function noteReadBriefs(HookCall $call): void
    {
        foreach ($this->unreadBriefs as $key => $reading) {
            if (! self::isToolCall($call, $reading['tool']) || ! $call->isJournalToolWith($reading['recordId'])) {
                continue;
            }

            $this->seenBriefs = array_values(array_unique([...$this->seenBriefs, $key]));

            unset($this->unreadBriefs[$key]);
        }
    }

    /**
     * Notes that the agent is told at this count, and says whether that is the first time: tools that ran side by side end
     * one by one at the same count.
     */
    private function noteCount(): bool
    {
        $isNew = $this->notifiedAtToolUses !== $this->countedToolUses();

        $this->notifiedAtToolUses = $this->countedToolUses();

        return $isNew;
    }

    /**
     * Has the line wait for the next tool or prompt.
     */
    private function say(string $line): void
    {
        $this->pendingKey = new Some('goal:'.Str::ulid());
        $this->pending = new Some($line);
    }

    /**
     * Notes that the agent read the direction.
     */
    private function present(): void
    {
        foreach ($this->pendingBrief as $key) {
            $this->seenBriefs[] = $key;
        }

        foreach ($this->lead as $key) {
            $this->given = array_values(array_unique([...$this->given, $key]));
            $this->isPresented = true;
        }

        $this->pending = new None();
        $this->pendingBrief = new None();
    }

    /**
     * Notes that the prompt gave the direction.
     *
     * @return list<never>
     */
    private function presentNow(): array
    {
        $this->present();

        return [];
    }

    /**
     * Notes that the overview gave the brief of the work in focus whole.
     */
    private function noteOverview(): void
    {
        foreach ($this->goals->atStop($this->actorId)->lead as $goal) {
            if (! $goal->isInOverview) {
                continue;
            }

            foreach ($goal->brief as $brief) {
                $this->seenBriefs = array_values(array_unique([
                    ...$this->seenBriefs,
                    self::briefKey($goal->record, $brief),
                ]));
            }
        }
    }

    /**
     * Lets stops be refused again.
     */
    private function goOn(): void
    {
        if ($this->refusedStops > 0) {
            $this->refusedStops = 0;
            $this->isNoticed = false;
        }
    }

    /**
     * Notifies each who waits for one of the duties, once for each chat.
     *
     * @param  list<RequiredGoalItem>  $items
     * @return Generator<mixed, UnansweredStopsPassed>
     */
    private function notice(array $items): Generator
    {
        $this->isNoticed = true;

        $told = [];

        foreach ($items as $item) {
            foreach ($this->writer->subjectOf($item) as $subject) {
                $chat = "{$item->inboxId}:{$subject->writerId}";

                if (isset($told[$chat])) {
                    continue;
                }

                $told[$chat] = true;

                yield new UnansweredStopsPassed(
                    $this->actorId,
                    $subject->writerId,
                    $subject->chat,
                    $item->action,
                    "unanswered:{$item->messageId}:{$subject->writerId}",
                    $item->messageId,
                );
            }
        }
    }

    /**
     * The duty that leads, with its words.
     *
     * @return Option<RequiredSubject>
     */
    private function leadingSubject(): Option
    {
        foreach ($this->required->of($this->actorId) as $item) {
            if ($this->lead->isSameAs(new Some($item->key()))) {
                return $this->writer->subjectOf($item);
            }
        }

        return new None();
    }

    /**
     * How many tools the agent may use before it has to deal with the duty.
     */
    private function limit(): int
    {
        return $this->settings->numberOf(ReplyDuringTurnState::TOOL_USES_BEFORE_REPLYING);
    }

    /**
     * The name of the brief of the record as it stands.
     */
    private static function briefKey(RecordReference $record, string $brief): string
    {
        return $record->toText().':'.hash('xxh128', $brief);
    }

    /**
     * Whether the call ran the tool of the journal of that name and did not fail.
     */
    private static function isToolCall(HookCall $call, string $tool): bool
    {
        $isNamed = $call->toolName
            ->filter(static fn (string $name): bool => JournalTool::isNamed($name)
                && JournalTool::nameOf($name) === $tool)
            ->isDefined();

        return $isNamed && ! $call->isFailedTool;
    }
}
