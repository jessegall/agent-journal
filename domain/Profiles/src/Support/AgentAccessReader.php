<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\CurrentWalk;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Contracts;
use Domain\Profiles\Dto\AgentAccess;
use Domain\Profiles\Models\Profile;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Finds the profiles an agent is held to: its own, and for a native subagent also those of the agents above it in the
 * same driver. All states of one walk share what was read, and the next walk reads it again.
 */
#[Scoped]
final class AgentAccessReader implements Contracts\AgentAccessReader
{
    /**
     * What the profiles read in the walk allow, by actor id.
     *
     * @var array<string, AgentAccess>
     */
    private array $access = [];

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
     * {@inheritDoc}
     */
    #[Override]
    public function accessOf(string $actorId): AgentAccess
    {
        $this->forgetOtherWalk();

        return $this->access[$actorId] ??= $this->read($actorId);
    }

    /**
     * Lets go of what was read in another walk, and between walks of everything.
     */
    private function forgetOtherWalk(): void
    {
        $number = $this->walk->number();

        if ($number->isDefined() && $number->isSameAs($this->walkNumber)) {
            return;
        }

        $this->access = [];
        $this->walkNumber = $number;
    }

    /**
     * What the profiles that hold the agent allow as they stand now.
     */
    private function read(string $actorId): AgentAccess
    {
        $giverIds = $this->agents->findMany(AgentFilters::nativeGiversOf($actorId), new ActorIds());
        $profile = Profile::query()->forAgent($actorId)->option();
        $profiles = [...$profile];

        foreach ($giverIds as $giverId) {
            array_push($profiles, ...Profile::query()->forAgent($giverId)->option());
        }

        return new AgentAccess($profiles, $profile->isDefined());
    }
}
