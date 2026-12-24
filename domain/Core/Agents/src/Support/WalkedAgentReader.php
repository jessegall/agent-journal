<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Contracts\CurrentWalk;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads an agent and its open run once for all states of one walk, under the lock of its stack. The next walk reads it again, as its
 * driver, account and parent can change, and what it may do depends on them.
 */
#[Scoped]
final class WalkedAgentReader
{
    /**
     * The agents read in the walk, by actor id.
     *
     * @var array<string, Option<Agent>>
     */
    private array $agents = [];

    /**
     * The open runs read in the walk, by actor id.
     *
     * @var array<string, Option<DriverRun>>
     */
    private array $runs = [];

    /**
     * The number of the walk they were read in.
     *
     * @var Option<int>
     */
    private Option $walkNumber;

    public function __construct(private readonly CurrentWalk $walk, private readonly DriverRunStore $store)
    {
        $this->walkNumber = new None();
    }

    /**
     * The agent with the actor id; none for an actor that is no agent.
     *
     * @param  string  $actorId
     * @return Option<Agent>
     */
    public function agentOf(string $actorId): Option
    {
        $this->forgetEarlierWalk();

        return $this->agents[$actorId] ??= self::read($actorId);
    }

    /**
     * Those whose agent program started the actor inside itself, by actor id, the nearest first; nobody for any other
     * agent.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function nativeGiversOf(string $actorId): array
    {
        $giverIds = [];
        $agent = $this->agentOf($actorId);

        while ($agent->filter(static fn (Agent $child): bool => $child->isNative())->isDefined()) {
            $agent = $agent->flatMap(static fn (Agent $child): Option => Option::fromValue($child->parent));

            foreach ($agent as $giver) {
                $giverIds[] = $giver->actor_id;
            }
        }

        return $giverIds;
    }

    /**
     * The open run of the actor; none while it has none.
     *
     * @param  string  $actorId
     * @return Option<DriverRun>
     */
    public function openRunOf(string $actorId): Option
    {
        $this->forgetEarlierWalk();

        return $this->runs[$actorId] ??= $this->store->openRunOfActor($actorId);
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

        $this->agents = [];
        $this->runs = [];
        $this->walkNumber = $number;
    }

    /**
     * The agent as it stands now.
     *
     * @param  string  $actorId
     * @return Option<Agent>
     */
    private static function read(string $actorId): Option
    {
        return Agent::query()->forActorId($actorId)->option();
    }
}
