<?php

declare(strict_types=1);

namespace Domain\Profiles\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Sessions\Events\FileChangesRecorded;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\Profiles\Models\Profile;
use Generator;

/**
 * Holds an agent to its profile's access: refuses the tools it does not allow, and starts the checks of its requirements
 * when it changes files. The profile counts as it is at each call.
 */
#[State(AgentActorType::class, 'profiles.root', isRoot: true)]
final class ProfileRootState extends ActorState
{
    public function __construct(private readonly StateBuilder $states) {}

    // ----------[ Hooks ]----------

    /**
     * Refuses a tool the agent's profile does not allow, and allows a native subagent only when the profile does.
     *
     * @param  HookCall  $call
     * @return iterable<StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        $refusal = Profile::query()->forAgent($this->actorId)->option()
            ->flatMap(static fn (Profile $profile): Option => $profile->access->refusalOf($call));

        foreach ($refusal as $reason) {
            return [StateResponse::deny($reason)];
        }

        if ($call->toolType->is(ToolType::Subagent)) {
            return [StateResponse::allow()];
        }

        return [];
    }

    /**
     * Starts the checks of a file an edit tool changed, before the scan of the folder records it.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ActorState>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        if ($call->targetFiles !== []) {
            yield $this->validateChanges();
        }
    }

    // ----------[ Events ]----------

    /**
     * Starts the checks of the files the agent changed, with whatever tool.
     *
     * @param  FileChangesRecorded  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('actorId')]
    public function onFileChangesRecorded(FileChangesRecorded $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield $this->validateChanges();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The checks of the agent's changes, which make every requirement due again when they run already.
     */
    private function validateChanges(): ActorState
    {
        return $this->states->build(ValidateChangesState::class, [], $this->actorId);
    }
}
