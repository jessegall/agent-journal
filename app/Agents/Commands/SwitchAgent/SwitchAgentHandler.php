<?php

declare(strict_types=1);

namespace App\Agents\Commands\SwitchAgent;

use App\Accounts\Models\Account;
use App\Agents\AgentStopService;
use App\Agents\Commands\ChangeAgentModel\ChangeAgentModelCommand;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\CommandRefusal;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionSwitchResolver;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Dtos\SessionOptions;
use App\Sessions\Models\SessionSwitch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('The switch and its model change commit together.')]
final readonly class SwitchAgentHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     * @param  AgentSessionResolver<AgentSession>  $lockedAgentSessionResolver
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private AccountResolver $account,

        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,

        #[Lock]
        private AgentSessionResolver $lockedAgentSessionResolver,

        #[Resolver]
        private SessionSwitchResolver $switch,

        #[Bind, Lock]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private AgentStopService $stops,

    ) {}

    /**
     * The agent runs on the driver, account and model; on its own driver and account this is a change of model.
     *
     * @return Generator<int, ChangeAgentModelCommand|OpenSessionCommand, mixed, void>
     *
     * @throws SessionSettingRefused
     * @throws StartRefused
     * @throws CommandRefusal when either driver runs its sessions in their own terminal
     */
    public function handle(SwitchAgentCommand $command): Generator
    {
        $agent = $this->agent->resolve()->refuseRetired();
        $options = $this->startableOptions($command);

        $session = $this->changeableSession($agent);

        if ($session !== null && ! $session->isDeparting()
            && $session->driver_key->equals($options->driver) && $session->account_id === $options->accountId) {
            yield new ChangeAgentModelCommand($agent->id, $session->id, $command->model);

            return;
        }

        if ($session !== null) {
            $this->rememberSwitch($options->withEffort($session->effort), $session);

            return;
        }

        yield new OpenSessionCommand($agent->id, $options);
    }

    /**
     * What the agent switches to, on a driver the journal may start a session on, with that driver's usual effort.
     *
     * @throws CommandRefusal when the driver runs its sessions in their own terminal
     */
    private function startableOptions(SwitchAgentCommand $command): SessionOptions
    {
        $driver = $this->drivers->get($command->driver);
        $driver->assertStartableByJournal();
        $account = $this->accountFor($command, $driver);

        return new SessionOptions($driver->key(), $account->id, $command->model, $driver->defaultEffort());
    }

    /**
     * The journal changes a live session only on a driver it runs; a terminal session's driver is chosen in its terminal.
     *
     * @throws CommandRefusal
     */
    private function assertChangeable(AgentSession|null $session): void
    {
        if ($session === null) {
            return;
        }

        $this->drivers->get($session->driver_key)->assertChangeableByJournal();
    }

    private function accountFor(SwitchAgentCommand $command, AgentDriver $driver): Account
    {
        $account = $this->account->resolve();

        if (! $account->driver->equals($driver->key())) {
            throw StartRefused::accountOfOtherDriver($account->label, $driver->label());
        }

        if (! in_array($command->model, $driver->models(), true)) {
            throw SessionSettingRefused::notOffered('model', $command->model, $driver->label());
        }

        return $account;
    }

    /**
     * The running session is asked to stop, and what the agent switches to is remembered for when it has.
     */
    private function rememberSwitch(SessionOptions $options, AgentSession $session): void
    {
        $departing = $this->lockedAgentSessionResolver->one($session->id)->resolve();

        $switch = $this->switch->for($departing)->optional()->resolve()->getOrCall(
            static fn () => SessionSwitch::create($departing),
        );

        $switch->remember($options);
        $this->stops->stop($departing);
    }

    private function changeableSession(Agent $agent): AgentSession|null
    {
        $session = $this->agentSessionResolver->liveFor($agent->id)->optional()->resolve()->getOrElse(null);
        $this->assertChangeable($session);

        return $session;
    }
}
