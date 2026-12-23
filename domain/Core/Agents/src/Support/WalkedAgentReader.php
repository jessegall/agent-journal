<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\CurrentWalk;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads an agent once for all states of one walk, under the lock of its stack. The next walk reads it again, as its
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
     * The number of the walk they were read in.
     *
     * @var Option<int>
     */
    private Option $walkNumber;

    public function __construct(private readonly CurrentWalk $walk)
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
        $number = $this->walk->number();

        if ($number->isEmpty()) {
            return self::read($actorId);
        }

        if (! $number->isSameAs($this->walkNumber)) {
            $this->agents = [];
            $this->walkNumber = $number;
        }

        return $this->agents[$actorId] ??= self::read($actorId);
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
