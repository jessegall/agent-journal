<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentStartDriver;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Dto\AgentStartRequest;
use Domain\Core\Agents\Dto\PreparedAgentStart;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Agent;
use LogicException;

/**
 * Finds the start driver of a place, and refuses what that decides when it is not what was chosen or allowed.
 */
final readonly class AgentStartPlanner
{
    public function __construct(private Journal $journal, private AgentAccountAccess $access) {}

    /**
     * The one start driver of the place; refused when the part of the journal that has it is off.
     */
    public function driverFor(AgentPlace $place): AgentStartDriver
    {
        $drivers = $this->journal->extensions()->implementing(AgentStartDriver::class)->make();
        $accepting = array_filter($drivers, static fn (AgentStartDriver $driver): bool => $driver->accepts($place));

        if (count($accepting) > 1) {
            throw new LogicException('Several start drivers accept the place '.$place::class.'.');
        }

        return array_first($accepting) ?? throw AgentRefused::placeUnavailable();
    }

    /**
     * The program and the account the driver has for the start. A new agent gets the provider and the account chosen for
     * it; one that goes on keeps its own, while somebody it works for may still use that account.
     *
     * @param  AgentStartDriver  $driver
     * @param  AgentStartRequest  $request
     * @param  Option<Agent>  $agent  the agent that goes on; none for a new one
     * @return PreparedAgentStart
     */
    public function plan(
        AgentStartDriver $driver,
        AgentStartRequest $request,
        Option $agent = new None(),
    ): PreparedAgentStart {
        $plan = $driver->prepare($request);

        if ($request->data instanceof NewAgentData) {
            self::assertChosen($request->data, $plan);
        }

        foreach ($agent as $existing) {
            self::assertKept($existing, $plan);

            $this->access->assertMayGoOn($existing);
        }

        return $plan;
    }

    /**
     * Refuses a plan on another provider or account than was chosen.
     */
    private static function assertChosen(NewAgentData $data, PreparedAgentStart $plan): void
    {
        $provider = $plan->driver::provider();
        $isOnAccount = $data->accountId->getOrElse($plan->accountId) === $plan->accountId;

        if (! $isOnAccount || new $provider()->key() !== $data->provider) {
            throw AgentRefused::startChanged();
        }
    }

    /**
     * Refuses a plan on another program or account than the agent has.
     */
    private static function assertKept(Agent $agent, PreparedAgentStart $plan): void
    {
        if ($agent->account_id !== $plan->accountId || $agent->driver !== $plan->driver) {
            throw AgentRefused::startChanged();
        }
    }
}
