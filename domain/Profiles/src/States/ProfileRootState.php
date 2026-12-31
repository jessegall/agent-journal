<?php

declare(strict_types=1);

namespace Domain\Profiles\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\Shell\Lines\Dto\ShellLine;
use App\Engine\Shell\Lines\ShellLineReader;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentMoved;
use Domain\Profiles\Enums\AddressRequestStatus;
use Domain\Profiles\Events\AddressRequestDecided;
use Domain\Profiles\Events\ProfileEvent;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Support\AgentAccessReader;
use Generator;
use Override;

/**
 * Holds an agent to its profile's access: refuses the tools it does not allow, starts the checks of its requirements
 * when it changes files, and gives it what a user decided about its addresses. The profile counts as it is at each call.
 */
#[StaleAfter(ProfileEvent::class, AgentMoved::class)]
#[State(AgentActorType::class, 'profiles.root', isRoot: true)]
final class ProfileRootState extends ActorState implements ToolRuleSource
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly AgentAccessReader $access,
        private readonly ShellLineReader $lines,
        private readonly AgentsApi $agents,
        private readonly ActorResolver $actors,
        private readonly WorkingFolderReader $folders,
    ) {}

    /**
     * Refuses the tools a profile that holds the agent does not allow, and allows a child agent of its driver when they
     * do.
     *
     * @param  ToolCaller  $caller
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        $access = $this->access->accessOf((string) $this->actorId);

        return [
            ...$access->toolRules($access->onlyReads() && $this->worksInOwnContainer()),
            ToolRuleData::allow(ToolConditionData::ofTypes(ToolType::Agent)),
        ];
    }

    // ----------[ Hooks ]----------

    /**
     * Refuses what changes a file, for an agent that only reads.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        // Most tools change no file, and those look up no profile.
        if (! $this->changesFiles($call, false) || ! $this->access->accessOf((string) $this->actorId)->onlyReads()) {
            return;
        }

        if ($this->worksInOwnContainer() && ! $this->changesFiles($call, true)) {
            return;
        }

        yield StateResponse::deny(__('profiles.prompts.only_reads'));
    }

    /**
     * Starts the checks of a file an edit tool changed, before the scan of the folder records it. An agent whose stop
     * cannot wait for them leaves them to the one that is responsible for its changes.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ActorState>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        if ($call->targetFiles !== [] && $call->canHoldStop) {
            yield from $this->validateChanges();
        }
    }

    // ----------[ Events ]----------

    /**
     * Starts the checks of the files the agent is responsible for, with whatever tool they were changed.
     *
     * @param  FileChangesRecorded  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('responsibleActorId')]
    public function onFileChangesRecorded(FileChangesRecorded $event): Generator
    {
        if ($event->responsibleActorId === $this->actorId) {
            yield from $this->validateChanges();
        }
    }

    /**
     * Gives an agent that requested addresses what a user decided about them.
     *
     * @param  AddressRequestDecided  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('recipientActorIds')]
    public function onAddressRequestDecided(AddressRequestDecided $event): Generator
    {
        if (! in_array($this->actorId, $event->recipientActorIds, true)) {
            return;
        }

        foreach (AddressRequest::findById($event->requestId) as $request) {
            $record = RecordReference::to(AddressRequest::class, $request->id);

            yield WakeLine::about($record, self::decisionLineOf($request));
        }
    }

    // ----------[ Internals ]----------

    /**
     * Whether the agent works in a container that mounts no folder of a project writable. A native agent works in that of
     * the agent that started it, which may mount one.
     */
    private function worksInOwnContainer(): bool
    {
        return $this->agents->findFirst(AgentFilters::forActors((string) $this->actorId))
            ->filter(static fn (AgentContract $agent): bool => ! $agent->isNative && $agent->worksInAgentContainer)
            ->filter($this->mountsNothingWritable(...))
            ->isDefined();
    }

    /**
     * Whether no folder of a project is mounted writable in the agent's container.
     */
    private function mountsNothingWritable(AgentContract $agent): bool
    {
        return ! $this->folders->mountsWritableFolder($this->actors->actorOf($agent->actorId));
    }

    /**
     * Whether the tool writes, or runs a command that changes a file that stays.
     */
    private function changesFiles(HookCall $call, bool $isContained): bool
    {
        if ($call->toolType->is(ToolType::Write)) {
            return true;
        }

        // A process may name another machine, so its line is judged as one on a machine wherever the agent runs.
        $isInShell = $call->shellCall->isDefined();

        return $call->shellCall
            ->map(static fn (ShellCall $shell): string => $shell->command)
            ->orElse($call->processCommand())
            ->map($this->lines->read(...))
            ->filter(static fn (ShellLine $line): bool => $line->changesFilesWhere($isContained && $isInShell))
            ->isDefined();
    }

    /**
     * What the agent reads about the decision.
     */
    private static function decisionLineOf(AddressRequest $request): string
    {
        $isAllowed = $request->status->is(AddressRequestStatus::Allowed);
        $prompt = $isAllowed ? 'profiles.prompts.addresses_allowed' : 'profiles.prompts.addresses_refused';

        return __($prompt, [
            'addresses' => implode(', ', $request->addressLabels()),
            'profile' => $request->profile->name,
        ]);
    }

    /**
     * The checks of the agent's changes, which make every requirement due again when they run already; none for an agent
     * whose profile asks for no check.
     *
     * @return Generator<mixed, ActorState>
     */
    private function validateChanges(): Generator
    {
        if ($this->access->accessOf((string) $this->actorId)->hasRequirements()) {
            yield $this->states->build(ValidateChangesState::class, [], $this->actorId);
        }
    }
}
