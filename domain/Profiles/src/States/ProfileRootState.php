<?php

declare(strict_types=1);

namespace Domain\Profiles\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Actors\Models\Actor;
use Domain\Profiles\Models\Profile;
use PhpOption\Option;

/**
 * Holds an agent to its profile: refuses the tools it does not allow. The profile counts as it is at each call.
 */
#[State(Actor::class, 'profiles.root', isRoot: true)]
final class ProfileRootState extends ActorState
{
    // ----------[ Hooks ]----------

    /**
     * Refuses a tool the agent's profile does not allow.
     *
     * @return iterable<StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): iterable
    {
        $refusal = $this->profile()
            ->flatMap(static fn (Profile $profile): Option => $profile->access->refusalOf($call));

        foreach ($refusal as $reason) {
            return [
                StateResponse::deny($reason),
            ];
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The profile the agent works by, if it has one.
     *
     * @return Option<Profile>
     */
    private function profile(): Option
    {
        return Profile::query()->ofAgent($this->actorId)->option();
    }
}
