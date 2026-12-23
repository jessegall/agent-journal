<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use App\Engine\Shell\Events\ProcessAskedAbout;
use App\Engine\Shell\Events\ProcessStopFailed;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Commands\RecordAgentBranch\RecordAgentBranchCommand;
use Domain\Core\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\Data\UpdateAgentData;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Events\AgentWaitStarted;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Overview\AgentOverview;
use Domain\Core\Agents\Support\ShownTextWriter;
use Domain\Core\Inboxes\Events\TaggedReplyDropped;
use Generator;
use Override;

/**
 * The state every agent starts with: it gives an agent back from another driver what it missed, and pushes a small
 * state for each piece of its work.
 */
#[State(AgentActorType::class, 'agents.root', isRoot: true)]
final class AgentsRootState extends ActorState
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly CurrentInbox $inbox,
        private readonly AgentOverview $overview,
        private readonly ActorResolver $actors,
        private readonly ShownTextWriter $shownTexts,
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
     * Has the agent read its overview first when it holds anything for it, also after a compaction.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ActorState|ContextLine>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        $actor = $this->actors->actorOf($this->actorId);

        if ($this->overview->textsFor($actor, $this->inbox->id()) !== []) {
            yield from $this->readingOfOverview();
        }
    }

    /**
     * Has an agent that comes back from another driver read its overview, which holds what it missed.
     *
     * @param  HookCall  $call
     * @return list<ActorState|ContextLine>
     */
    #[Hook(HookType::SessionResumed)]
    public function onSessionResumed(HookCall $call): array
    {
        $actor = $this->actors->actorOf($this->actorId);

        if ($this->overview->missedBy($actor, $this->inbox->id())->isDefined()) {
            return $this->readingOfOverview();
        }

        return [];
    }

    /**
     * Writes what the agent showed since its last message before it uses the next tool, whether the tool goes on or not,
     * so the text stands above that tool and above the messages that follow.
     *
     * @param  HookCall  $call
     * @return list<OnDelivery>
     */
    #[Hook(HookType::ToolRequested, includesSubagents: false)]
    public function onToolRequested(HookCall $call): array
    {
        $told = $call->writtenTexts();
        $writtenAt = $call->writtenAt();
        $write = fn (): array => $this->shownTexts->batchesOf($told, $writtenAt);

        return [...$this->modelChangeOf($call), new OnDelivery($write, otherwise: new Some($write))];
    }

    /**
     * Keeps the model a driver in a terminal runs on, as the user chooses it there, and the Git branch it starts on.
     *
     * @param  HookCall  $call
     * @return list<UpdateAgentCommand|RecordAgentBranchCommand>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): array
    {
        return [...$this->modelChangeOf($call), ...$this->branchChangeOf($call)];
    }

    /**
     * Keeps the Git branch the agent works on once a tool finished, as that tool may have switched it.
     *
     * @param  HookCall  $call
     * @return list<RecordAgentBranchCommand>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): array
    {
        return $this->branchChangeOf($call);
    }

    // ----------[ Events ]----------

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
            $values = [
                'heldNotices' => [$event->source => $event->text],
                'heldInboxIds' => self::bySource($event->source, $event->inboxId),
                'heldVersions' => self::bySource($event->source, $event->version),
            ];

            yield $this->states->build(HeldNoticesState::class, $values, $this->actorId);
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

            $values = ['heldNotices' => ["reply-dropped:{$event->messageId}" => $text]];

            yield $this->states->build(HeldNoticesState::class, $values, $this->actorId);
        }
    }

    /**
     * Pushes a stop of the agent's turn when the user requested one.
     *
     * @param  DriverRunStopRequested  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('actorId')]
    public function onDriverRunStopRequested(DriverRunStopRequested $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield $this->states->build(StopTurnState::class, ['runId' => $event->runId], $this->actorId);
        }
    }

    /**
     * Puts a waiting state on the stack when the actor says it waits for one of its background processes.
     *
     * @param  AgentWaitStarted  $event
     * @return Generator<mixed, ActorState>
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
    }

    /**
     * Tells the agent that a process it started ended, and starts it again for that when it is idle; one of a native
     * child of it is the child's own to follow.
     *
     * @param  BackgroundProcessEnded  $event
     * @return Generator<mixed, ReplyToNotice>
     */
    #[ForActor('actorId')]
    public function onBackgroundProcessEnded(BackgroundProcessEnded $event): Generator
    {
        if ($event->actorId !== $this->actorId || $event->isOfSubagent) {
            return;
        }

        $values = [
            'name' => $event->name,
            'process' => $event->processId,
        ];

        $notice = $event->exitCode
            ->map(static fn (int $code): string => __('agents.prompts.process_ended', [...$values, 'code' => $code]))
            ->getOrElse($event->mayStillRun
                ? __('agents.prompts.process_unreachable', $values)
                : __('agents.prompts.process_stopped', $values));

        yield from $this->noticesIn($event->subject, $notice);
    }

    /**
     * Asks the agent whether it still needs a command that has run in the background for long.
     *
     * @param  ProcessAskedAbout  $event
     * @return Generator<mixed, ReplyToNotice>
     */
    #[ForActor('actorId')]
    public function onProcessAskedAbout(ProcessAskedAbout $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        yield from $this->noticesIn($event->subject, __('agents.prompts.process_asked_about', [
            'name' => $event->name,
            'process' => $event->processId,
            'minutes' => $event->minutesLeft,
        ]));
    }

    /**
     * Tells the agent that a command of it still runs after it was asked to end.
     *
     * @param  ProcessStopFailed  $event
     * @return Generator<mixed, ReplyToNotice>
     */
    #[ForActor('actorId')]
    public function onProcessStopFailed(ProcessStopFailed $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        yield from $this->noticesIn($event->subject, __('agents.prompts.process_stop_failed', [
            'name' => $event->name,
            'process' => $event->processId,
        ]));
    }

    // ----------[ Internals ]----------

    /**
     * The notice to the agent in the inbox the subject names; none for a subject that is no inbox.
     *
     * @param  string  $subject
     * @param  string  $notice
     * @return Generator<mixed, ReplyToNotice>
     */
    private function noticesIn(string $subject, string $notice): Generator
    {
        foreach (InboxSubject::inboxIdOf($subject) as $inboxId) {
            yield new ReplyToNotice($this->actorId, $inboxId, $notice);
        }
    }

    /**
     * The change to the model the driver tells it runs on, for an agent that works outside a container and has another;
     * the journal itself chooses the model of an agent in one.
     *
     * @param  HookCall  $call
     * @return list<UpdateAgentCommand>
     */
    private function modelChangeOf(HookCall $call): array
    {
        $agent = Agent::query()->forActorIds([$this->actorId])->option()
            ->filterNot(static fn (Agent $agent): bool => $agent->worksInAgentContainer());

        $command = $agent->flatMap(static fn (Agent $agent): Option => $call->reportedModel()
            ->flatMap(new ($agent->driver::provider())()->modelReportedAs(...))
            ->filterNot(static fn (DriverModel $model): bool => $model->key() === $agent->model->key())
            ->map(static fn (DriverModel $model): UpdateAgentCommand => new UpdateAgentCommand(
                $agent->id,
                UpdateAgentData::new(model: $model->key()),
            )));

        return [...$command];
    }

    /**
     * The change to the Git branch the agent works on, when it tells another one than the journal knows.
     *
     * @param  HookCall  $call
     * @return list<RecordAgentBranchCommand>
     */
    private function branchChangeOf(HookCall $call): array
    {
        $command = $call->workingBranch()->flatMap(fn (string $branch): Option => Agent::query()
            ->forActorIds([$this->actorId])
            ->option()
            ->filterNot(static fn (Agent $agent): bool => $agent->isOnBranch($branch))
            ->map(
                static fn (Agent $agent): RecordAgentBranchCommand => new RecordAgentBranchCommand($agent->id, $branch),
            ));

        return [...$command];
    }

    /**
     * The line that sends the agent to its overview, and the state that holds its tools until it read it.
     *
     * @return list<ActorState|ContextLine>
     */
    private function readingOfOverview(): array
    {
        return [
            new ContextLine(__('agents.prompts.read_overview', ['tool' => ReadOverviewTool::NAME])),
            $this->states->build(ReadOverviewState::class, [], $this->actorId),
        ];
    }

    /**
     * The value under the source of its notice; an empty list when there is none.
     *
     * @template TValue
     *
     * @param  string  $source
     * @param  Option<TValue>  $value
     * @return array<string, TValue>
     */
    private static function bySource(string $source, Option $value = new None()): array
    {
        return $value->map(static fn (mixed $held): array => [$source => $held])->getOrElse([]);
    }
}
