<?php

declare(strict_types=1);

namespace App\Agents\Commands\SwitchAgent;

use App\Accounts\Models\Account;
use App\Agents\Commands\ChangeAgentRunSettings\ChangeAgentRunSettingsCommand;
use App\Agents\Commands\RequestAgentSessionDeparture\RequestAgentSessionDepartureCommand;
use App\Agents\Exceptions\SessionSettingRefused;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\CommandRefusal;
use App\Drivers\Contracts\AgentDriver;
use App\Drivers\DriverService;
use App\Resolvers\Accounts\AccountResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Commands\OpenSession\OpenSessionCommand;
use App\Sessions\Dtos\SessionOptions;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;

/**
 * @deprecated
 */
#[Atomic]

final readonly class SwitchAgentHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     * @param  AgentSessionResolver<Option<AgentSession>>  $session
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private AccountResolver $account,

        #[Optional, Lock]
        private AgentSessionResolver $session,

        #[Lock]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * The agent runs on the driver, account and model; on its own driver and account this is a change of model.
     *
     * @return Generator<int, ChangeAgentRunSettingsCommand|RequestAgentSessionDepartureCommand|OpenSessionCommand, mixed, void>
     *
     * @throws SessionSettingRefused
     * @throws StartRefused
     * @throws CommandRefusal when either driver runs its sessions in their own terminal
     */
    public function handle(SwitchAgentCommand $command): Generator
    {
        $agent = $this->liveAgent($command);
        $options = $this->startableOptions($command);
        $session = $this->changeableSession($command);

        if ($this->isSessionModelChange($session, $options)) {
            yield new ChangeAgentRunSettingsCommand($session->id, $command->model);

            return;
        }

        if ($session !== null) {
            $this->rememberSwitch($options, $session);

            yield new RequestAgentSessionDepartureCommand($session->id);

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
     * The journal changes a live session only on a driver it runs; a terminal session's driver is chosen in its
     * terminal.
     *
     * @throws CommandRefusal
     */
    private function assertChangeable(AgentSession|null $session = null): void
    {
        if ($session === null) {
            return;
        }

        $this->drivers->get($session->driver_key)->assertChangeableByJournal();
    }

    private function accountFor(SwitchAgentCommand $command, AgentDriver $driver): Account
    {
        $account = $this->account->byId($command->accountId)->resolve();

        if (! $account->driver->equals($driver->key())) {
            throw StartRefused::accountOfOtherDriver($account->label, $driver->label());
        }

        $driver->assertOffersModel($command->model);

        return $account;
    }

    /**
     * The agent the command names, refused when it is retired.
     *
     * @throws StartRefused
     */
    private function liveAgent(SwitchAgentCommand $command): Agent
    {
        $agent = $this->agent->byId($command->agentId)->resolve();
        $agent->assertNotRetired();

        return $agent;
    }

    /**
     * Whether the switch only changes the model: the session stays, on the same driver and account.
     */
    private function isModelChange(AgentSession $session, SessionOptions $options): bool
    {
        return ! $session->isDeparting()
            && $session->driver_key->equals($options->driver)
            && $session->account_id === $options->accountId;
    }

    /**
     * The running session is asked to stop, and what the agent switches to, with its effort, is remembered for when
     * it has.
     */
    private function rememberSwitch(SessionOptions $selected, AgentSession $session): void
    {
        $options = $selected->withEffort($session->effort);
        $switch = $session->switch;

        if ($switch === null) {
            $session->createSessionSwitch($options);
        } else {
            $switch->remember($options);
        }
    }

    private function changeableSession(SwitchAgentCommand $command): AgentSession|null
    {
        $session = $this->session->liveForAgent($command->agentId)->resolve()->getOrElse(null);
        $this->assertChangeable($session);

        return $session;
    }

    /** @phpstan-assert-if-true !=null $session */
    private function isSessionModelChange(
        AgentSession|null $session,
        SessionOptions $options,
    ): bool {
        return $session !== null && $this->isModelChange($session, $options);
    }
}
