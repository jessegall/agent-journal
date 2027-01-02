<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Drivers\Accounts\UsageLimitWords;
use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Data\HoldingProcessData;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Events\RecordShared;
use App\Engine\Records\Events\RecordTransferred;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Events\ProcessRanSilently;
use App\Engine\Shell\Events\ProcessReviewRequested;
use App\Engine\Shell\Events\ProcessStopFailed;
use App\Engine\Shell\ProcessEndKey;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Concerns\HasNoToolRules;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HeldLine;
use App\Engine\States\StartLine;
use App\Engine\States\StartWithHook;
use App\Engine\States\WakeLine;
use App\Engine\Triggers\Events\WordsShown;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Commands\AgentCommand;
use Domain\Core\Agents\Commands\ConfirmAccount\ConfirmAccountCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Commands\GoOnAfterStop\GoOnAfterStopCommand;
use Domain\Core\Agents\Commands\RecordAgentBranch\RecordAgentBranchCommand;
use Domain\Core\Agents\Commands\RecordCopyLag\RecordCopyLagCommand;
use Domain\Core\Agents\Commands\RecordUsedChoice\RecordUsedChoiceCommand;
use Domain\Core\Agents\Commands\RecordUsedCompactWindow\RecordUsedCompactWindowCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\Contracts\OutsiderReader;
use Domain\Core\Agents\Contracts\OutsideTurnEndedEvent;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Data\HeldNoticeData;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Data\UsedChoiceData;
use Domain\Core\Agents\Dto\ChatPrompt;
use Domain\Core\Agents\Events\AgentAbilitiesSwitched;
use Domain\Core\Agents\Events\AgentAssigned;
use Domain\Core\Agents\Events\AgentDeleted;
use Domain\Core\Agents\Events\AgentGivenUp;
use Domain\Core\Agents\Events\AgentGoesOnAfterStop;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Events\AgentProcessesStopped;
use Domain\Core\Agents\Events\AgentRestarted;
use Domain\Core\Agents\Events\AgentReturned;
use Domain\Core\Agents\Events\AgentStoppedWithAnother;
use Domain\Core\Agents\Events\AgentsWaitedInLine;
use Domain\Core\Agents\Events\AgentWaitEnded;
use Domain\Core\Agents\Events\AgentWaitsForRoom;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\Events\AgentWorkArrived;
use Domain\Core\Agents\Events\ChildCopyFellBehind;
use Domain\Core\Agents\Events\HealthAlertNoticed;
use Domain\Core\Agents\Events\RecordReplyUnwritten;
use Domain\Core\Agents\Events\RequiredGoalsChanged;
use Domain\Core\Agents\Events\RequiredStopRefused;
use Domain\Core\Agents\Events\RestartStillHeld;
use Domain\Core\Agents\Events\SlowQueriesSummed;
use Domain\Core\Agents\Events\UnansweredStopsPassed;
use Domain\Core\Agents\Events\WorkProgressReported;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Messages\ShownWordsReader;
use Domain\Core\Agents\Messages\TakeoverTextWriter;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Overview\OverviewLineWriter;
use Domain\Core\Agents\States\Contracts\RequiredGoal;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Domain\Core\Agents\Support\ContextSizeReader;
use Domain\Core\Agents\Support\CopyLagPrompt;
use Domain\Core\Agents\Support\LongProcessNoticeReader;
use Domain\Core\Agents\Support\ManifestCommandReader;
use Domain\Core\Agents\Support\OutputStreamingPrompt;
use Domain\Core\Agents\Support\ProcessEndPrompt;
use Domain\Core\Agents\Support\ProcessReviewPrompt;
use Domain\Core\Agents\Support\SharedRecordLine;
use Domain\Core\Agents\Support\ShownTextWriter;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Agents\Support\WordsForReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\TagRefusal;
use Domain\Core\Inboxes\Events\AgentMessageRefused;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\Events\TaggedReplyDropped;
use Domain\Core\Inboxes\Events\TaggedReplyRefused;
use Domain\Core\Inboxes\Events\TurnReplyWritten;
use Domain\Core\Inboxes\InboxFilters;
use Generator;
use Illuminate\Container\Container;
use Illuminate\Support\Str;
use Override;

/**
 * The state every agent starts with: it gives an agent back from another driver what it missed, and pushes a small
 * state for each piece of its work.
 */
#[State(AgentActorType::class, 'agents.root', isRoot: true)]
final class AgentsRootState extends ActorState implements ToolRuleSource
{
    use HasNoToolRules;

    /**
     * How many stopped processes the line that wakes an agent names.
     */
    private const int NAMED_PROCESSES_LIMIT = 5;

    /**
     * The agent whose message started the running turn and when; none for a turn anything else started.
     *
     * @var Option<array{actorId: string, since: string}>
     */
    public Option $asked;

    /**
     * When the running turn began, for one that began with a message; none for any other turn.
     *
     * @var Option<string>
     */
    public Option $messageTurnBeganAt;

    /**
     * Whether the agent stopped with another and has not gone on.
     */
    public bool $isStoppedWithAnother = false;

    /**
     * Whether others stopped with the agent and have not gone on.
     */
    public bool $hasStoppedWithIt = false;

    /**
     * The chat that was deleted with the agent above this one.
     *
     * @var Option<string>
     */
    public Option $chatDeletedWithParent;

    public function __construct(
        private readonly StateBuilder $states,
        private readonly CurrentInbox $inbox,
        private readonly OverviewLineWriter $overviewLines,
        private readonly TakeoverTextWriter $takeover,
        private readonly ActorResolver $actors,
        private readonly ShownTextWriter $shownTexts,
        private readonly KnownFrameReader $frames,
        private readonly ManifestCommandReader $manifestCommands,
        private readonly WalkedAgentReader $agents,
        private readonly ProcessEndPrompt $processEnds,
        private readonly LongProcessNoticeReader $longProcesses,
        private readonly OutsiderReader $outsiders,
        private readonly CopyLagPrompt $lagPrompt,
        private readonly CurrentRun $currentRun,
        private readonly DriverRunStore $runs,
        private readonly ContextSizeReader $sizes,
        private readonly ShownWordsReader $shownWords,
        private readonly RecordTypeRegistry $recordTypes,
        private readonly ActorNameReader $names,
        private readonly AgentRunnerResolver $runners,
        private readonly InboxesApi $inboxes,
        private readonly UserActorType $users,
    ) {}

    // ----------[ Lifecycle ]----------

    /**
     * Pushes the states every agent keeps from its start.
     *
     * @return Generator<mixed, ActorState>
     */
    #[Override]
    public function onEnter(): Generator
    {
        yield $this->states->build(ShellLineState::class, [], $this->actorId);
        yield $this->states->build(MessagesState::class, [], $this->actorId);
        yield $this->states->build(PublishedTextState::class, [], $this->actorId);
    }

    // ----------[ Hooks ]----------

    /**
     * Starts the script prompt state, keeps what a driver in a terminal starts on, and refreshes the overview after a
     * session start or compaction.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ActorState|AgentCommand<mixed>|StartLine>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        if (! $call->isNativeStart()) {
            $startedAt = Option::when(! $call->isAfterCompaction(), CarbonImmutable::now()->toIso8601String());
            $manifests = $call->projectManifests();
            $commands = $this->manifestCommands->commandsIn($manifests);

            $values = [
                'manifestCommands' => $commands,
                'sessionStartedAt' => $startedAt,
            ];

            yield $this->states->build(ScriptPromptState::class, $values, $this->actorId);

            if (! $call->isAfterCompaction()) {
                yield from $this->startSettingsOf($call);
            }
        }

        yield from $this->readingOfOverview();
    }

    /**
     * Has an agent that takes up its session after messages came while it ran on another program read its overview,
     * which holds them.
     *
     * @param  HookCall  $call
     * @return list<ActorState|StartLine>
     */
    #[Hook(HookType::SessionResumed)]
    public function onSessionResumed(HookCall $call): array
    {
        $actor = $this->actors->actorOf($this->actorId);

        foreach ($this->inbox->id()->flatMap($this->takeover->countFor($actor, ?)) as $missed) {
            return [
                new StartLine($this->overviewLines->lineForReturn($this->actorId, $missed)),
                $this->states->build(ReadOverviewState::class, ['isBack' => true], $this->actorId),
            ];
        }

        return [];
    }

    /**
     * Writes what the agent showed since its last message before its next tool, so the text stands above that tool; before
     * a tool of the journal the newest text waits for a reply. A native agent in a container gets a notice about when its
     * access ends.
     *
     * @param  HookCall  $call
     * @return list<AgentCommand<mixed>|AtomicCommandBatch|ContextLine>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        return [
            ...$this->settingsChangeOf($call),
            ...$this->shownTexts->batchesBefore($call, $this->asked),
            ...$this->nativeWaitNotice($call),
        ];
    }

    /**
     * Keeps the model and the effort a driver in a terminal runs on, as the user chooses them there, and the Git branch it
     * starts on, and notifies an agent whose copy of the project fell behind.
     *
     * @param  HookCall  $call
     * @return list<AgentCommand<mixed>|ChildCopyFellBehind|ContextLine|WordsShown>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        $this->asked = $this->askedBy($call);

        $messageIds = MessageTextWriter::messageIdsIn((string) $call->promptText());
        // A turn that goes on after a cut-off also answers what came before it, which no list of this turn holds.
        $isCutOff = str_starts_with($call->promptWords(), __('agents.prompts.cut_off'));

        $isForMessage = ! $isCutOff && ($messageIds !== []
            || $call->promptText() === JournalPrompt::of(__('agents.prompts.message_waiting')));

        $this->messageTurnBeganAt = Option::when($isForMessage, CarbonImmutable::now()->toIso8601String());

        return [
            ...$this->goingOn(),
            ...$this->settingsChangeOf($call),
            ...$this->branchChangeOf($call),
            ...$this->lagChangeOf($call),
            ...$this->shownWords->shownTo($this->actorId, $messageIds),
        ];
    }

    /**
     * Keeps a model or an effort the user chose right before they closed the terminal.
     *
     * @param  HookCall  $call
     * @return list<AgentCommand<mixed>>
     */
    #[Hook(HookType::SessionEnded)]
    public function onSessionEnded(HookCall $call): array
    {
        return $this->settingsChangeOf($call);
    }

    /**
     * Keeps the Git branch the agent works on once a tool finished, as that tool may have switched it, and lets go of what
     * the agent wrote right before its reply when the tool sent one. The first tool of the journal the session loads starts
     * the state that follows those.
     *
     * @param  HookCall  $call
     * @return list<ConfirmAccountCommand|RecordAgentBranchCommand|StartWithHook>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): array
    {
        $this->shownTexts->dropReplaced($call);

        return [
            ...$this->branchChangeOf($call),
            ...$this->loadedToolsOf($call),
            ...$this->confirmedAccount(),
            ...$this->overviewMarkOf($call),
        ];
    }

    // ----------[ Events ]----------

    /**
     * Starts the notice state for a parent that has yet to record a child agent warning.
     *
     * @param  WorkProgressReported  $event
     * @return Generator<mixed, StartWithHook>
     */
    #[ForActor('parentActorId')]
    public function onWorkProgressReported(WorkProgressReported $event): Generator
    {
        if ($event->parentActorId !== $this->actorId) {
            return;
        }

        $holders = $this->frames->holdersOf(SilentAgentsState::class, [$this->actorId]);

        if ($holders === []) {
            yield new StartWithHook($this->states->build(SilentAgentsState::class, [], $this->actorId));
        }
    }

    /**
     * Keeps that the copy of the agent was removed, until its next prompt.
     *
     * @param  AgentCopyMeasured  $event
     * @return Generator<int, ActorState>
     */
    #[ForActor('actorId')]
    public function onAgentCopyMeasured(AgentCopyMeasured $event): Generator
    {
        if ($event->actorId === $this->actorId && $event->bytes->isEmpty()) {
            yield $this->states->build(LostCopyState::class, [], $this->actorId);
        }
    }

    /**
     * Refuses starts or notices of errors of the journal once a user switches that.
     *
     * @param  AgentAbilitiesSwitched  $event
     * @return Generator<int, ActorState>
     */
    #[ForActor('actorId')]
    public function onAgentAbilitiesSwitched(AgentAbilitiesSwitched $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        if (! $event->startsAgents) {
            yield $this->states->build(NoStartsState::class, [], $this->actorId);
        }

        if ($event->hearsJournalErrors) {
            yield $this->states->build(JournalErrorsState::class, [], $this->actorId);
        }
    }

    /**
     * Holds a notice for the agent when a child agent it wrote to again works in a new copy, as the one it had was
     * removed.
     *
     * @param  AgentReturned  $event
     * @return Generator<int, HeldLine>
     */
    #[ForActor('parentActorId')]
    public function onAgentReturned(AgentReturned $event): Generator
    {
        $isOfAgent = $event->parentActorId->isSameAs(new Some($this->actorId));

        if ($isOfAgent && $this->frames->holdersOf(LostCopyState::class, [$event->actorId]) !== []) {
            $text = __('agents.prompts.started_agent_copy_anew', ['name' => $event->name]);
            $source = "lost-copy:{$event->agentId}:".CarbonImmutable::now()->getTimestamp();

            yield new HeldLine($source, $text);
        }
    }

    /**
     * Has the agent await the brief of its new work, which notices start no turn without.
     *
     * @param  AgentAssigned  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('actorId')]
    public function onAgentAssigned(AgentAssigned $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            $values = [
                'awaitedBriefId' => $event->briefId,
                'awaitedInboxId' => $event->inboxId,
            ];

            yield $this->states->build(HeldNoticesState::class, $values, $this->actorId);
        }
    }

    /**
     * Notifies the agent of an alert on the health of the journal, and starts it when it does nothing.
     *
     * @param  HealthAlertNoticed  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorIds')]
    public function onHealthAlertNoticed(HealthAlertNoticed $event): Generator
    {
        if (in_array($this->actorId, $event->actorIds, true)) {
            yield new WakeLine($event->record, $event->line);
        }
    }

    /**
     * Notifies the agent how many kinds of slow queries were new, and starts it when it does nothing.
     *
     * @param  SlowQueriesSummed  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorIds')]
    public function onSlowQueriesSummed(SlowQueriesSummed $event): Generator
    {
        if (in_array($this->actorId, $event->actorIds, true)) {
            yield new WakeLine('slow-query', trans_choice('agents.prompts.slow_query_summary', $event->count));
        }
    }

    /**
     * Notifies the agent that one it started still waits to restart, and starts it when it does nothing.
     *
     * @param  RestartStillHeld  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('parentActorId')]
    public function onRestartStillHeld(RestartStillHeld $event): Generator
    {
        if ($event->parentActorId !== $this->actorId) {
            return;
        }

        $processes = array_map(self::processPromptOf(...), $event->processes);

        yield new WakeLine("restart-held:{$event->actorId}", __('agents.prompts.restart_held', [
            'name' => $event->name,
            'processes' => implode(', ', $processes),
        ]));
    }

    /**
     * Notifies the agent what came of a record, and starts it when it does nothing.
     *
     * @param  RecordReplyUnwritten  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onRecordReplyUnwritten(RecordReplyUnwritten $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new WakeLine($event->record, $event->line);
        }
    }

    /**
     * Holds work that arrived for the agent until its next step, and starts the agent for work that says so.
     *
     * @param  AgentWorkArrived  $event
     * @return Generator<mixed, HeldLine|WakeLine>
     */
    #[ForActor('actorId')]
    public function onAgentWorkArrived(AgentWorkArrived $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        if ($event->startsAgent) {
            yield new WakeLine($event->source, $event->text, $event->inboxId, $event->version, $event->writerId);

            return;
        }

        yield new HeldLine($event->source, $event->text, $event->inboxId, $event->version, $event->writerId);
    }

    /**
     * Holds the words about a child's copy that misses commits.
     *
     * @param  ChildCopyFellBehind  $event
     * @return Generator<mixed, HeldLine>
     */
    #[ForActor('parentActorId')]
    public function onChildCopyFellBehind(ChildCopyFellBehind $event): Generator
    {
        if ($event->parentActorId === $this->actorId) {
            yield new HeldLine($event->source, $event->text);
        }
    }

    /**
     * Notifies the agent once that a record was shared with it.
     *
     * @param  RecordShared  $event
     * @return Generator<mixed, HeldLine>
     */
    #[ForActor('audienceActorId')]
    public function onRecordShared(RecordShared $event): Generator
    {
        if ($event->audienceActorId->isSameAs(new Some($this->actorId)) && $event->sharerId !== $this->actorId) {
            $key = 'agents.shared_record.notice';

            yield SharedRecordLine::of($this->recordTypes, $this->names, $event->sharerId, $event->record, $key);
        }
    }

    /**
     * Notifies the agent once that a record is its own from now on.
     *
     * @param  RecordTransferred  $event
     * @return Generator<mixed, HeldLine>
     */
    #[ForActor('receiverId')]
    public function onRecordTransferred(RecordTransferred $event): Generator
    {
        if ($event->receiverId === $this->actorId && $event->giverId !== $this->actorId) {
            $key = 'agents.shared_record.given';

            yield SharedRecordLine::of($this->recordTypes, $this->names, $event->giverId, $event->record, $key);
        }
    }

    /**
     * Pushes the held notices state with a notice held for the agent.
     *
     * @param  AgentNoticeHeld  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('actorId')]
    public function onAgentNoticeHeld(AgentNoticeHeld $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            $isInSharedChat = $event->inboxId->filter($this->outsiders->isIn(...))->isDefined();
            $isFromOutside = $event->writerId->filter($this->outsiders->isOutsider(...))->isDefined();

            $notice = HeldNoticeData::from([
                'text' => $event->text,
                'inboxId' => $event->inboxId,
                'version' => $event->version,
                'needsOwnTurn' => $isInSharedChat || $isFromOutside,
                'startsAgent' => $event->startsAgent,
                'writerId' => $event->writerId,
            ]);

            yield $this->holding($event->source, $notice);

            if ($this->expectsTurn($event)) {
                yield $this->untaken($event->source);
            }
        }
    }

    /**
     * Adds a notice to the agent's next hook call that its answer given with the reply command was dropped, as it had
     * already replied to that message.
     *
     * @param  TaggedReplyDropped  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('writerId')]
    public function onTaggedReplyDropped(TaggedReplyDropped $event): Generator
    {
        if ($event->writerId === $this->actorId) {
            $text = __('agents.prompts.reply_dropped', ['message' => $event->messageId]);

            yield $this->holding("reply-dropped:{$event->messageId}", HeldNoticeData::from(['text' => $text]));
        }
    }

    /**
     * Adds a notice to the agent's next hook call that a guard held back words nobody answered it about.
     *
     * @param  AgentMessageRefused  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('writerId')]
    public function onAgentMessageRefused(AgentMessageRefused $event): Generator
    {
        if ($event->writerId !== $this->actorId || $event->isAnswered) {
            return;
        }

        $text = $event->inboxId
            ->map(static fn (string $inboxId): string => __('agents.prompts.message_refused', [
                'inbox' => $inboxId,
                'reason' => $event->reason,
            ]))
            ->getOrElse(__('agents.prompts.inbox_refused', ['reason' => $event->reason]));

        $key = sha1(implode("\n", [$text, ...$event->body]));

        yield $this->holding("message-refused:{$key}", HeldNoticeData::from(['text' => $text]));
    }

    /**
     * Adds a notice to the agent's next hook call that words it addressed with a reply command were not sent there.
     *
     * @param  TaggedReplyRefused  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('writerId')]
    public function onTaggedReplyRefused(TaggedReplyRefused $event): Generator
    {
        if ($event->writerId === $this->actorId) {
            $key = $event->reason === TagRefusal::MayNotWrite ? 'tag_refused_inbox' : 'tag_refused_message';
            $text = __("agents.prompts.{$key}", ['inbox' => $event->namedInboxId]);

            yield $this->holding("tag-refused:{$event->namedInboxId}", HeldNoticeData::from(['text' => $text]));
        }
    }

    /**
     * Pushes a stop of the agent's turn when the user requested one, and, when the work ended, what its
     * next turn is told of that.
     *
     * @param  DriverRunStopRequested  $event
     * @return Generator<mixed, ActorState|RequiredGoalsChanged>
     */
    #[ForActor('actorId')]
    public function onDriverRunStopRequested(DriverRunStopRequested $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        if ($event->work === StoppedWork::Ended) {
            yield $this->states->build(StoppedWorkState::class, ['subject' => $event->subject], $this->actorId);
        }

        // A run that ended by now has no turn left to stop, and nothing would end the state.
        if ($this->runs->exists(DriverRunFilters::all()->only($event->runId)->open())) {
            yield $this->states->build(StopTurnState::class, ['runId' => $event->runId], $this->actorId);
        }

        yield new RequiredGoalsChanged($this->actorId);
    }

    /**
     * Keeps that a stop took the agent along, or took others along with it.
     *
     * @param  AgentStoppedWithAnother  $event
     * @return list<never>
     */
    #[ForActor('actorIds')]
    public function onAgentStoppedWithAnother(AgentStoppedWithAnother $event): array
    {
        $this->isStoppedWithAnother = $this->isStoppedWithAnother || $event->actorId === $this->actorId;
        $this->hasStoppedWithIt = $this->hasStoppedWithIt || $event->stopperActorId === $this->actorId;

        return [];
    }

    /**
     * Notifies the agent that was stopped with another that it may go on, and starts it when it does nothing.
     *
     * @param  AgentGoesOnAfterStop  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onAgentGoesOnAfterStop(AgentGoesOnAfterStop $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        $text = __('agents.prompts.go_on_after_stop');

        if ($event->endedProcessNames !== []) {
            $names = implode(', ', array_slice($event->endedProcessNames, 0, self::NAMED_PROCESSES_LIMIT));
            $text .= ' '.__('agents.prompts.processes_stopped_along', ['names' => $names]);
        }

        yield new WakeLine("go-on-after-stop:{$event->agentId}", $text);
    }

    /**
     * Notifies an agent that dropped out that its turn was cut off and what to go on with, which starts it again.
     *
     * @param  AgentRestarted  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onAgentRestarted(AgentRestarted $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        $text = __('agents.prompts.dropped_out').' '.$event->words;

        yield new WakeLine("restart:{$event->runId}", $text);
    }

    /**
     * Notifies the agent above one that did not come back what nobody took over.
     *
     * @param  AgentGivenUp  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('toldActorIds')]
    public function onAgentGivenUp(AgentGivenUp $event): Generator
    {
        if (! in_array($this->actorId, $event->toldActorIds, true)) {
            return;
        }

        $names = $this->names->namesOf([$event->actorId]);
        $work = implode(', ', array_map(static fn (RecordReference $record): string => $record->toText(), $event->records));

        $name = $names[$event->actorId] ?? $event->actorId;

        $text = __('agents.prompts.given_up', [
            'name' => $name,
            'work' => $work,
        ]);

        yield new WakeLine("given-up:{$event->actorId}", $text);
    }

    /**
     * Notifies the agent above one whose provider has no room when it is started again.
     *
     * @param  AgentWaitsForRoom  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('toldActorIds')]
    public function onAgentWaitsForRoom(AgentWaitsForRoom $event): Generator
    {
        if (! in_array($this->actorId, $event->toldActorIds, true)) {
            return;
        }

        $names = $this->names->namesOf([$event->actorId]);
        $time = CarbonImmutable::parse($event->dueAt)->utc()->format('H:i:s');

        $reason = UsageLimitWords::areIn($event->reason)
            ? __('agents.prompts.without_room.busy')
            : Str::limit($event->reason, 80);

        $text = __('agents.prompts.without_room', [
            'name' => $names[$event->actorId] ?? $event->actorId,
            'reason' => $reason,
            'time' => $time,
        ]);

        yield new WakeLine("without-room:{$event->actorId}:{$event->dueAt}", $text);
    }

    /**
     * Puts a waiting state on the stack when the actor says it waits for one of its background processes.
     *
     * @param  AgentWaitStarted  $event
     * @return Generator<mixed, ActorState|RequiredGoalsChanged>
     */
    #[ForActor('actorId')]
    public function onAgentWaitStarted(AgentWaitStarted $event): Generator
    {
        $isAnotherActor = $event->actorId !== $this->actorId;

        if ($isAnotherActor) {
            return;
        }

        yield $this->states->build(WaitingState::class, [
            'processId' => $event->processId,
            'title' => $event->title,
            'inboxId' => $event->inboxId,
        ], $this->actorId);

        yield new RequiredGoalsChanged($this->actorId);
    }

    /**
     * Notifies the agent that a process it started ended, and starts it again for that when it is idle; not for an end
     * that needs no notice. One of a native child of it is the child's own to follow.
     *
     * @param  BackgroundProcessEnded  $event
     * @return Generator<mixed, ActorState|DeliverNotice>
     */
    #[ForActor('actorId')]
    public function onBackgroundProcessEnded(BackgroundProcessEnded $event): Generator
    {
        if ($event->actorId !== $this->actorId || $event->isOfNative) {
            return;
        }

        $isWaitedFor = $this->isWaitingFor($event->processId);

        foreach ($this->processEnds->promptOf($event, $isWaitedFor) as $notice) {
            yield from $this->endNoticesOf($event, $notice);
        }
    }

    /**
     * Notifies the agent once that all its processes were stopped, unless it did that itself.
     *
     * @param  AgentProcessesStopped  $event
     * @return Generator<mixed, DeliverNotice>
     */
    #[ForActor('actorId')]
    public function onAgentProcessesStopped(AgentProcessesStopped $event): Generator
    {
        $isAnotherActor = $event->actorId !== $this->actorId;

        if ($isAnotherActor || $event->stopperActorId === $this->actorId) {
            return;
        }

        yield from $this->noticesIn($event->subject, $this->processEnds->promptOfAll($event));
    }

    /**
     * Sends the agent the request to review a running background command, and starts it for that when it is idle. The
     * agent above it gets a notice of one that runs long.
     *
     * @param  ProcessReviewRequested  $event
     * @return Generator<mixed, DeliverNotice>
     */
    #[ForActor('actorId')]
    public function onProcessReviewRequested(ProcessReviewRequested $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        yield from $this->noticesIn($event->subject, ProcessReviewPrompt::promptOf($event));
        yield from $this->longProcesses->noticeOf($event);
    }

    /**
     * Notifies the agent once how to let the output of a test or build that shows nothing stream.
     *
     * @param  ProcessRanSilently  $event
     * @return Generator<mixed, DeliverNotice>
     */
    #[ForActor('actorId')]
    public function onProcessRanSilently(ProcessRanSilently $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        yield from $this->noticesIn($event->subject, __('agents.prompts.process_silent', [
            'process' => $event->number->getOrElse($event->processId),
            'hint' => OutputStreamingPrompt::promptHintOf($event->command),
        ]));
    }

    /**
     * Notifies the agent that a command of it still runs after its end was requested.
     *
     * @param  ProcessStopFailed  $event
     * @return Generator<mixed, DeliverNotice>
     */
    #[ForActor('actorId')]
    public function onProcessStopFailed(ProcessStopFailed $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        yield from $this->noticesIn($event->subject, __('agents.prompts.process_stop_failed', [
            'name' => $event->name,
            'process' => $event->number->getOrElse($event->processId),
        ]));
    }

    /**
     * Pushes the state that follows the line its agents wait in from its next measure, unless it follows one already.
     *
     * @param  AgentsWaitedInLine  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('actorId')]
    public function onAgentsWaitedInLine(AgentsWaitedInLine $event): Generator
    {
        $isFollowed = $this->frames->holdersOf(ProcessLineState::class, [$this->actorId]) !== [];

        if ($event->actorId === $this->actorId && ! $isFollowed) {
            $values = ['measuredAt' => CarbonImmutable::now()->toIso8601String()];

            yield $this->states->build(ProcessLineState::class, $values, $this->actorId);
        }
    }

    /**
     * Has what the agent owes worked out again once it wrote a message to somebody, which may have answered what its
     * direction names.
     *
     * @param  MessageCreated  $event
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[ForActor('writerId')]
    public function onMessageCreated(MessageCreated $event): Generator
    {
        if ($event->writerId === $this->actorId && ! $event->isNarration && $this->hasDirection()) {
            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Has what the agent has to do first worked out again, once a turn on words from outside is over.
     *
     * @param  OutsideTurnEndedEvent  $event
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[ForActor('actorId')]
    public function onOutsideTurnEnded(OutsideTurnEndedEvent $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Has the direction worked out, once something may have changed what the agent has to do first.
     *
     * @param  RequiredGoalsChanged  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('actorId')]
    public function onRequiredGoalsChanged(RequiredGoalsChanged $event): Generator
    {
        if ($event->actorId !== $this->actorId || $this->hasDirection() || ! $this->owesRequiredGoal()) {
            return;
        }

        yield $this->states->build(GoalDirectionState::class, [], $this->actorId);
    }

    /**
     * Keeps the first refused stop for a required goal, when no direction counts it yet.
     *
     * @param  RequiredStopRefused  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('actorId')]
    public function onRequiredStopRefused(RequiredStopRefused $event): Generator
    {
        if ($event->actorId === $this->actorId && ! $this->hasDirection()) {
            yield $this->states->build(GoalDirectionState::class, ['refusedStops' => 1], $this->actorId);
        }
    }

    /**
     * Has the direction worked out again once the agent reacted, which answers a message.
     *
     * @param  MessageReactionAdded  $event
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[ForActor('actorId')]
    public function onMessageReactionAdded(MessageReactionAdded $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Has the direction worked out again once a message is gone.
     *
     * @param  MessageDeleted  $event
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[ForActor('memberActorIds')]
    public function onMessageDeleted(MessageDeleted $event): Generator
    {
        if (in_array($this->actorId, $event->memberActorIds, true)) {
            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Has the direction worked out again once a turn of the agent wrote its reply.
     *
     * @param  TurnReplyWritten  $event
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[ForActor('writerId')]
    public function onTurnReplyWritten(TurnReplyWritten $event): Generator
    {
        if ($event->origin->actorId === $this->actorId) {
            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Has the direction worked out again once the agent stopped waiting.
     *
     * @param  AgentWaitEnded  $event
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[ForActor('actorId')]
    public function onAgentWaitEnded(AgentWaitEnded $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Deletes the agent when its last chat with a user is gone, or refreshes the duties that remain.
     *
     * @param  InboxDeleted  $event
     * @return Generator<mixed, DeleteAgentCommand|RequiredGoalsChanged>
     */
    #[ForActor('memberActorIds')]
    public function onInboxDeleted(InboxDeleted $event): Generator
    {
        if (! in_array($this->actorId, $event->memberActorIds, true)) {
            return;
        }

        if ($this->chatDeletedWithParent->select($event->inboxId)->isDefined()) {
            $this->chatDeletedWithParent = new None();

            yield new RequiredGoalsChanged($this->actorId);

            return;
        }

        foreach ($this->agentOfLastChat($event) as $agent) {
            $chatId = new Some($event->inboxId);
            $data = DeleteAgentData::new(isForced: true, deletedChatId: $chatId);

            yield new DeleteAgentCommand($agent->id, $data);

            return;
        }

        yield new RequiredGoalsChanged($this->actorId);
    }

    /**
     * Has the direction worked out again once the agent left a chat.
     *
     * @param  InboxMemberRemoved  $event
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[ForActor('memberId')]
    public function onInboxMemberRemoved(InboxMemberRemoved $event): Generator
    {
        if ($event->memberId === $this->actorId) {
            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Has the direction worked out again once the agent that gave this one work is gone.
     *
     * @param  AgentDeleted  $event
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[ForActor('childActorIds')]
    public function onAgentDeleted(AgentDeleted $event): Generator
    {
        if (in_array($this->actorId, $event->childActorIds, true)) {
            $this->chatDeletedWithParent = $event->deletedChatId;

            yield new RequiredGoalsChanged($this->actorId);
        }
    }

    /**
     * Gives the agent a line, and starts it, when one it asked ended its turn without an answer.
     *
     * @param  UnansweredStopsPassed  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('recipientId')]
    public function onUnansweredStopsPassed(UnansweredStopsPassed $event): Generator
    {
        if ($event->recipientId !== $this->actorId) {
            return;
        }

        $values = [
            'name' => $this->names->nameOf($event->actorId),
            'chat' => $event->chat,
            'message' => $event->messageId,
        ];

        yield new WakeLine($event->occurrence, __('agents.prompts.no_answer', $values));
    }

    // ----------[ Internals ]----------

    /**
     * Gives the agent to delete when it has no other chat with a user and no agent above it.
     *
     * @param  InboxDeleted  $event
     * @return Option<Agent>
     */
    private function agentOfLastChat(InboxDeleted $event): Option
    {
        if (! $this->users->includesAnyOf($event->memberActorIds)) {
            return new None();
        }

        $filters = InboxFilters::forAnyOf([$this->actorId])->withUsers();

        if ($this->inboxes->exists($filters)) {
            return new None();
        }

        return Agent::query()->forActorId($this->actorId)->withoutParent()->option();
    }

    /**
     * Whether the agent has a direction on its stack.
     */
    private function hasDirection(): bool
    {
        return $this->frames->holdersOf(GoalDirectionState::class, [$this->actorId]) !== [];
    }

    /**
     * Whether a state on the agent's stack holds it to a required goal now.
     */
    private function owesRequiredGoal(): bool
    {
        foreach ($this->frames->statesLikeEach([$this->actorId], RequiredGoal::class) as $states) {
            foreach ($states as $state) {
                if ($state instanceof RequiredGoal && $state->requiredGoals() !== []) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The direction to start for an overview the agent read, so it notes the brief that was in it.
     *
     * @param  HookCall  $call
     * @return list<StartWithHook>
     */
    private function overviewMarkOf(HookCall $call): array
    {
        $isOverview = $call->toolName->filter(JournalTool::isNamed(...))
            ->map(JournalTool::nameOf(...))
            ->isSameAs(new Some(ReadOverviewTool::NAME));

        if (! $isOverview || $call->isFailedTool || $this->hasDirection()) {
            return [];
        }

        return [new StartWithHook($this->states->build(GoalDirectionState::class, [], $this->actorId))];
    }

    /**
     * The command that has the agent, and those that stopped with it, go on; none when no stop is noted.
     *
     * @return list<GoOnAfterStopCommand>
     */
    private function goingOn(): array
    {
        if (! $this->isStoppedWithAnother && ! $this->hasStoppedWithIt) {
            return [];
        }

        $this->isStoppedWithAnother = false;
        $this->hasStoppedWithIt = false;

        return [new GoOnAfterStopCommand($this->actorId)];
    }

    /**
     * The process as a notice names it.
     */
    private static function processPromptOf(HoldingProcessData $process): string
    {
        return __('agents.prompts.restart_held.process', [
            'process' => $process->reference,
            'name' => $process->name,
        ]);
    }

    /**
     * Whether a turn is to take the notice up: one that starts the agent, or any for an agent in a place of its own,
     * whose driver is signalled for each.
     */
    private function expectsTurn(AgentNoticeHeld $event): bool
    {
        return $event->startsAgent || $this->runners->claimingRunnerOf($this->actorId)->isDefined();
    }

    /**
     * The state that looks whether the news of the source is taken.
     */
    private function untaken(string $source): ActorState
    {
        $news = [$source => CarbonImmutable::now()->toIso8601String()];

        return $this->states->build(UntakenNewsState::class, ['news' => $news], $this->actorId);
    }

    /**
     * Who the turn of the prompt is for, when another agent's message started it in one of the agent's chats.
     *
     * @param  HookCall  $call
     * @return Option<array{actorId: string, since: string}>
     */
    private function askedBy(HookCall $call): Option
    {
        if (MessageTextWriter::messageIdsIn($call->promptWords()) === []) {
            return new None();
        }

        $inboxId = $this->currentRun->origin()->flatMap(self::inboxOf(...));

        foreach ($inboxId as $chatId) {
            $at = $call->cameAt->map(CarbonImmutable::instance(...))->getOrElse(CarbonImmutable::now());

            // Made only now, as every hook makes this state and what it takes.
            $words = Container::getInstance()->make(WordsForReader::class);

            $prompt = new ChatPrompt($call->promptWords(), $this->actorId, $chatId);

            return $words->askedIn($prompt, $at);
        }

        return new None();
    }

    /**
     * The inbox the run works in.
     *
     * @param  RunOrigin  $origin
     * @return Option<string>
     */
    private static function inboxOf(RunOrigin $origin): Option
    {
        return InboxSubject::inboxIdOf($origin->subject);
    }

    /**
     * The wait notice for a native agent that just started, as its access ends with the turn.
     *
     * @param  HookCall  $call
     * @return Option<ContextLine>
     */
    private function nativeWaitNotice(HookCall $call): Option
    {
        if (! $call->isNativeRequest()) {
            return new None();
        }

        foreach ($this->currentRun->origin() as $origin) {
            $filters = DriverRunFilters::ofOrigin($origin)->withMachineRun();
            $run = $this->runs->findFirst($filters);

            return $run
                ->filter(static fn (DriverRunContract $found): bool => $found->worksInAgentContainer())
                ->map(static fn (): ContextLine => new ContextLine(__('agents.prompts.wait_for_native_agent')));
        }

        return new None();
    }

    /**
     * Whether the agent waits for this process, so it only goes on after a notice of the end.
     */
    private function isWaitingFor(string $processId): bool
    {
        $states = $this->frames->statesLike($this->actors->actorOf($this->actorId), WaitingState::class);

        return array_any(
            $states,
            static fn (ActorState $state): bool => $state instanceof WaitingState && $state->processId === $processId,
        );
    }

    /**
     * The notice to the agent in the inbox the subject names; none for a subject that is no inbox.
     *
     * @param  string  $subject
     * @param  string  $notice
     * @param  Option<string>  $source  what the notice is about, for one the agent may be shown in another way
     * @return Generator<mixed, DeliverNotice>
     */
    private function noticesIn(string $subject, string $notice, Option $source = new None()): Generator
    {
        foreach (InboxSubject::inboxIdOf($subject) as $inboxId) {
            yield new DeliverNotice($this->actorId, $inboxId, $notice, source: $source);
        }
    }

    /**
     * The notice of an ended process. One that was stopped with the turn of the agent waits for its next turn, as a notice
     * would start again what somebody just stopped.
     *
     * @param  BackgroundProcessEnded  $event
     * @param  string  $notice
     * @return Generator<mixed, ActorState|DeliverNotice>
     */
    private function endNoticesOf(BackgroundProcessEnded $event, string $notice): Generator
    {
        $source = ProcessEndKey::of($event->processId);

        if ($event->stopReason->select(StopReason::AgentStopped)->isDefined()) {
            yield $this->holding($source, HeldNoticeData::from(['text' => $notice]));

            return;
        }

        yield from $this->noticesIn($event->subject, $notice, new Some($source));
    }

    /**
     * The changes that keep what the driver in a terminal starts on, so a choice made before its first message is typed in
     * it too; none for an agent in a container.
     *
     * @param  HookCall  $call
     * @return list<RecordUsedChoiceCommand|RecordUsedCompactWindowCommand>
     */
    private function startSettingsOf(HookCall $call): array
    {
        return $this->agents->agentOf($this->actorId)
            ->filterNot(static fn (Agent $agent): bool => $agent->worksInAgentContainer())
            ->map(fn (Agent $agent): array => [
                ...$this->inbox->id()->map(self::startChoiceFor($agent, $call, ?)),
                ...$this->startWindowFor($agent),
            ])
            ->getOrElse([]);
    }

    /**
     * Keeps the model and the effort the journal started the driver with, or the model it reports when that is another.
     */
    private static function startChoiceFor(Agent $agent, HookCall $call, string $inboxId): RecordUsedChoiceCommand
    {
        $chosen = UsedChoiceData::ofAgent($agent->asResource());

        return new RecordUsedChoiceCommand($agent->id, self::reportedChoice($agent, $chosen, $call), $inboxId);
    }

    /**
     * Keeps the window the journal started the driver with; none when the driver chooses it itself.
     *
     * @param  Agent  $agent
     * @return list<RecordUsedCompactWindowCommand>
     */
    private function startWindowFor(Agent $agent): array
    {
        $window = $this->sizes->of($agent)->tokens;

        if ($window === 0) {
            return [];
        }

        return [new RecordUsedCompactWindowCommand($agent->id, $window, false)];
    }

    /**
     * The changes to the model, the effort and the window the driver reports, for an agent that works outside a container
     * and has others; the journal itself chooses those of an agent in one.
     *
     * @param  HookCall  $call
     * @return list<RecordUsedCompactWindowCommand|UpdateAgentCommand|RecordUsedChoiceCommand>
     */
    private function settingsChangeOf(HookCall $call): array
    {
        return $this->agents->agentOf($this->actorId)
            ->filterNot(static fn (Agent $agent): bool => $agent->worksInAgentContainer())
            ->map(fn (Agent $agent): array => [
                ...$this->windowChangeFor($agent, $call),
                ...$this->settingsChangesFor($agent, $call),
            ])
            ->getOrElse([]);
    }

    /**
     * The change to the window the driver compacts at, when it reports another one than before. On the same model a user
     * chose it in the driver, unless it is the size the journal gives the agent; another model brings its own.
     *
     * @param  Agent  $agent
     * @param  HookCall  $call
     * @return list<RecordUsedCompactWindowCommand>
     */
    private function windowChangeFor(Agent $agent, HookCall $call): array
    {
        $current = UsedChoiceData::ofAgent($agent->asResource());
        $before = $agent->used_choice->getOrElse($current);
        $isOnSameModel = self::reportedChoice($agent, $before, $call)->model === $before->model;
        $isFirst = $agent->used_compact_window->isEmpty();
        $isChosen = $isFirst ? $agent->compact_window === 0 : $isOnSameModel;

        $change = $call->reportedCompactWindow()
            ->filterNot(static fn (int $window): bool => $agent->used_compact_window->isSameAs(new Some($window)))
            ->map(fn (int $window): RecordUsedCompactWindowCommand => new RecordUsedCompactWindowCommand(
                $agent->id,
                $window,
                $isChosen && $window !== $this->sizes->of($agent)->tokens,
            ));

        return [...$change];
    }

    /**
     * The changes that give the agent what its driver reports, so its next start uses that and its chat shows it. What the
     * driver still reports as before changes nothing: a choice made in the journal then waits for it.
     *
     * @param  Agent  $agent
     * @param  HookCall  $call
     * @return list<UpdateAgentCommand|RecordUsedChoiceCommand>
     */
    private function settingsChangesFor(Agent $agent, HookCall $call): array
    {
        $current = UsedChoiceData::ofAgent($agent->asResource());
        $before = $agent->used_choice->getOrElse($current);
        $reported = self::reportedChoice($agent, $before, $call);

        if ($agent->used_choice->filter($reported->isSameAs(...))->isDefined()) {
            return [];
        }

        $records = [...$this->inbox->id()->map(self::recordOfChoice($agent, $reported, ?))];

        // A native agent has no settings of its own: it takes over what its driver reports as that is recorded.
        if ($agent->isNative()) {
            return $records;
        }

        $merged = $reported->mergedWith($before, $current);

        if ($merged->isSameAs($current)) {
            return $records;
        }

        // The chat shows a change only from a choice the agent used before.
        $first = $agent->used_choice->isEmpty() ? $this->inbox->id() : new None();
        $data = UpdateAgentData::new(model: $merged->model, effort: $merged->effort);

        return [
            ...$first->map(self::recordOfChoice($agent, $current, ?)),
            new UpdateAgentCommand($agent->id, $data),
            ...$records,
        ];
    }

    /**
     * What the driver of the agent runs on by its report; what it does not report is as it was before.
     */
    private static function reportedChoice(Agent $agent, UsedChoiceData $before, HookCall $call): UsedChoiceData
    {
        $provider = new ($agent->driver::provider())();

        $model = $call->reportedModel()
            ->flatMap($provider->models()->reportedAs(...))
            ->map(static fn (DriverModel $model): string => $model->key());

        $effort = $call->reportedEffort()
            ->flatMap($provider->models()->effortReportedAs(...))
            ->map(static fn (DriverEffort $effort): string => $effort->key());

        return UsedChoiceData::from([
            'accountId' => $agent->account_id,
            'provider' => $provider->key(),
            'model' => $model->getOrElse($before->model),
            'effort' => $effort->getOrElse($before->effort),
        ]);
    }

    /**
     * The command that keeps the agent on a new account, as only one that answered has it use a tool.
     *
     * @return list<ConfirmAccountCommand>
     */
    private function confirmedAccount(): array
    {
        return $this->agents->agentOf($this->actorId)
            ->filter(static fn (Agent $agent): bool => $agent->previous_choice->isDefined())
            ->map(static fn (Agent $agent): array => [new ConfirmAccountCommand($agent->id)])
            ->getOrElse([]);
    }

    /**
     * The change to the Git branch the agent works on, when it is another one than the journal has.
     *
     * @param  HookCall  $call
     * @return list<RecordAgentBranchCommand>
     */
    private function branchChangeOf(HookCall $call): array
    {
        return [...$call->workingBranch()->flatMap($this->branchChangeTo(...))];
    }

    /**
     * The change of the agent to the Git branch; none when it is on it already.
     *
     * @param  string  $branch
     * @return Option<RecordAgentBranchCommand>
     */
    private function branchChangeTo(string $branch): Option
    {
        return $this->agents->agentOf($this->actorId)
            ->filterNot(static fn (Agent $agent): bool => $agent->isOnBranch($branch))
            ->map(
                static fn (Agent $agent): RecordAgentBranchCommand => new RecordAgentBranchCommand($agent->id, $branch),
            );
    }

    /**
     * How far the agent's own copy lies behind when that changed, with a line for the agent while it misses commits, and a
     * notice for its parent once both sides changed another file.
     *
     * @param  HookCall  $call
     * @return list<RecordCopyLagCommand|ContextLine|ChildCopyFellBehind>
     */
    private function lagChangeOf(HookCall $call): array
    {
        $steps = [];

        foreach ($call->copyLag() as $lag) {
            foreach ($this->agents->agentOf($this->actorId) as $agent) {
                if ($agent->isBehindBy($lag)) {
                    continue;
                }

                $steps[] = new RecordCopyLagCommand($agent->id, $lag);

                if ($lag->hasNewFilesSince($agent->copy_lag)) {
                    array_push($steps, ...$this->lagPrompt->noticesForParent($agent->asResource(), $lag));
                }

                foreach ($this->lagPrompt->forAgent($this->actorId, $lag) as $words) {
                    $steps[] = new ContextLine($words);
                }
            }
        }

        return $steps;
    }

    /**
     * The state that keeps which tools of the journal the session loaded, for a call that loaded one while the agent has no
     * such state.
     *
     * @param  HookCall  $call
     * @return list<StartWithHook>
     */
    private function loadedToolsOf(HookCall $call): array
    {
        if ($call->loadedTools === [] || $this->isFollowingTools()) {
            return [];
        }

        return [new StartWithHook($this->states->build(LoadedToolsState::class, [], $this->actorId))];
    }

    /**
     * Whether the state that keeps the loaded tools runs already.
     */
    private function isFollowingTools(): bool
    {
        return $this->frames->holdersOf(LoadedToolsState::class, [$this->actorId]) !== [];
    }

    /**
     * The line that sends the agent to its overview, and the state that holds its tools until it read it.
     *
     * @return list<ActorState|StartLine>
     */
    private function readingOfOverview(): array
    {
        return [
            new StartLine($this->overviewLines->lineFor($this->actorId)),
            $this->states->build(ReadOverviewState::class, [], $this->actorId),
        ];
    }

    /**
     * The state that holds the notice for the agent, beside those it holds already.
     */
    private function holding(string $source, HeldNoticeData $notice): ActorState
    {
        $values = ['heldNotices' => [$source => $notice->heldNow()->toArray()]];

        return $this->states->build(HeldNoticesState::class, $values, $this->actorId);
    }

    /**
     * The command that records the choice the agent used, as shown in the chat.
     */
    private static function recordOfChoice(
        Agent $agent,
        UsedChoiceData $choice,
        string $inboxId,
    ): RecordUsedChoiceCommand {
        return new RecordUsedChoiceCommand($agent->id, $choice, $inboxId);
    }
}
