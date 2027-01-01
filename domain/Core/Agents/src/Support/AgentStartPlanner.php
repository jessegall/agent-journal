<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\AccountChooser;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentStartDriver;
use Domain\Core\Agents\Contracts\PlaceOnUsersMachine;
use Domain\Core\Agents\Data\NewAgentData;
use Domain\Core\Agents\Dto\AgentStartRequest;
use Domain\Core\Agents\Dto\OnMachine;
use Domain\Core\Agents\Dto\PreparedAgentStart;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Exceptions\AmbiguousAgentPlace;
use Domain\Core\Agents\Models\Agent;

/**
 * Finds the start driver of a place, and refuses what that decides when it is not what was chosen or allowed.
 */
final readonly class AgentStartPlanner
{
    public function __construct(
        private Journal $journal,
        private AgentAccountAccess $access,
        private AccountProviderRegistry $providers,
        private AccountChooser $chooser,
    ) {}

    /**
     * The one start driver of the place; refused when no part of the journal that is on starts agents there.
     */
    public function driverFor(AgentPlace $place): AgentStartDriver
    {
        $drivers = $this->journal->extensions()->implementing(AgentStartDriver::class)->make();
        $accepting = array_filter($drivers, static fn (AgentStartDriver $driver): bool => $driver->accepts($place));

        if (count($accepting) > 1) {
            throw AmbiguousAgentPlace::of($place);
        }

        return array_first($accepting) ?? throw match (true) {
            $place instanceof OnMachine => AgentRefused::machinesUnavailable(),
            default => AgentRefused::placeUnavailable(),
        };
    }

    /**
     * The start on the choice whose driver has an account with usage left there, the preferred one first. A start with a
     * chosen account or with no other choice stays as it is, and so does one with no account anywhere, which the place
     * then refuses.
     *
     * @param  AgentStartDriver  $driver
     * @param  AgentStartRequest  $request
     * @param  NewAgentData  $data
     * @param  list<AgentChoice>  $otherwise  the choices to take instead, in their order
     * @return NewAgentData
     */
    public function choose(
        AgentStartDriver $driver,
        AgentStartRequest $request,
        NewAgentData $data,
        array $otherwise,
    ): NewAgentData {
        if ($otherwise === [] || $data->accountId->isDefined()) {
            return $data;
        }

        $preferred = new AgentChoice($this->providers->of($data->provider), $data->model, $data->effort);
        $choices = [$preferred, ...$otherwise];

        foreach ($this->accountAmong($driver, $request, $choices) as $account) {
            $choice = array_find(
                $choices,
                static fn (AgentChoice $one): bool => $one->driver->equals($account->provider),
            );

            return NewAgentData::new(
                $choice->driver->key(),
                $choice->model,
                $choice->effort,
                $data->label,
                new Some($account->id),
                $data->role,
            );
        }

        return $data;
    }

    /**
     * The account the start takes among the choices. The other drivers are only asked when those before them have no
     * usage left.
     *
     * @param  AgentStartDriver  $driver
     * @param  AgentStartRequest  $request
     * @param  non-empty-list<AgentChoice>  $choices
     * @return Option<AccountContract>
     */
    private function accountAmong(AgentStartDriver $driver, AgentStartRequest $request, array $choices): Option
    {
        $accounts = [];

        foreach ($choices as $choice) {
            $found = $driver->accountsOn($request, $choice->driver);

            $accounts[] = $found;

            if (array_any($found, $this->chooser->canTakeTurn(...))) {
                break;
            }
        }

        return $this->chooser->chosen($accounts);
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

        self::assertChosen($request, $plan);

        foreach ($agent as $existing) {
            self::assertKept($existing, $plan);

            $this->access->assertMayGoOn($existing);
        }

        return $plan;
    }

    /**
     * Refuses a plan on another provider or account than was chosen.
     */
    private static function assertChosen(AgentStartRequest $request, PreparedAgentStart $plan): void
    {
        $data = $request->data;

        if (! $data instanceof NewAgentData) {
            return;
        }

        $provider = $plan->driver::provider();
        $isLocalSignIn = $request->place instanceof PlaceOnUsersMachine && ! new $provider()->signIn()->worksOnOtherMachines();
        $isOnAccount = $isLocalSignIn || $data->accountId->getOrElse($plan->accountId) === $plan->accountId;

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
