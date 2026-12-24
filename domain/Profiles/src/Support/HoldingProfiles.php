<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\CurrentWalk;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Models\Profile;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the profiles an agent is held to: its own, and for a native subagent also those of the agents above it in the
 * same driver. All states of one walk share what was read, and the next walk reads it again.
 */
#[Scoped]
final class HoldingProfiles
{
    /**
     * The profiles read in the walk, by actor id.
     *
     * @var array<string, list<Profile>>
     */
    private array $profiles = [];

    /**
     * The number of the walk they were read in.
     *
     * @var Option<int>
     */
    private Option $walkNumber;

    public function __construct(private readonly AgentsApi $agents, private readonly CurrentWalk $walk)
    {
        $this->walkNumber = new None();
    }

    /**
     * The profiles that hold the agent, its own first; none for an agent nobody gave one.
     *
     * @param  string  $actorId
     * @return list<Profile>
     */
    public function holding(string $actorId): array
    {
        $this->forgetEarlierWalk();

        return $this->profiles[$actorId] ??= $this->read($actorId);
    }

    /**
     * Lets go of what was read in another walk, and between walks of everything.
     */
    private function forgetEarlierWalk(): void
    {
        $number = $this->walk->number();

        if ($number->isDefined() && $number->isSameAs($this->walkNumber)) {
            return;
        }

        $this->profiles = [];
        $this->walkNumber = $number;
    }

    /**
     * The profiles that hold the agent as it stands now.
     *
     * @param  string  $actorId
     * @return list<Profile>
     */
    private function read(string $actorId): array
    {
        $giverIds = $this->agents->findMany(AgentFilters::nativeGiversOf($actorId), new ActorIds());
        $profiles = [];

        foreach ([$actorId, ...$giverIds] as $heldActorId) {
            foreach (Profile::query()->forAgent($heldActorId)->option() as $profile) {
                $profiles[] = $profile;
            }
        }

        return $profiles;
    }
}
