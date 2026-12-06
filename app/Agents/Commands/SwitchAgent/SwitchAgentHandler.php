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
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionSwitchResolver;
use App\Sessions\AgentSessionService;
use App\Sessions\Models\SessionSwitch;
use App\Support\Lifecycle\AgentLockService;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Generator;

// ----------[ Resolver Scopes ]----------

#[Scoped(Account::class, [
    new IdScope(new EntryValue('command.accountId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('The switch and its model change commit together.')]
final readonly class SwitchAgentHandler implements CommandHandler
{
    /**
     * @param  AccountResolver<Account>  $account
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private AccountResolver $account,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private AgentSessionService $sessions,
        private AgentStopService $stops,
        private AgentLockService $lifecycle,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
        #[Locked]
        private AgentSessionResolver $lockedAgentSessionResolver,
        #[Resolver]
        private SessionSwitchResolver $sessionSwitchResolver,

    ) {}

    /**
     * The agent runs on the driver, account and model; on its own driver and account this is a change of model.
     *
     * @return Generator<int, ChangeAgentModelCommand>
     *
     * @throws SessionSettingRefused
     * @throws StartRefused
     * @throws CommandRefusal when either driver runs its sessions in their own terminal
     */
    public function handle(SwitchAgentCommand $command): Generator
    {
        $agent = $this->lifecycle->lockExclusiveActive($command->agentId);
        $this->sessions->holdChangeLock($agent->id);
        $driver = $this->drivers->get($command->driver);
        $driver->assertStartableByJournal();
        $account = $this->accountFor($command, $driver);

        $session = $this->changeableSession($agent);

        if ($session !== null && ! $session->isDeparting()
            && $session->driver_key->equals($driver->key()) && $session->account_id === $account->id) {
            yield new ChangeAgentModelCommand($agent->id, $session->id, $command->model);

            return;
        }

        $this->switchSession($command, $agent, $driver, $account, $session);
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

    private function switchSession(
        SwitchAgentCommand $command,
        Agent $agent,
        AgentDriver $driver,
        Account $account,
        AgentSession|null $session,
    ): void {
        $effort = $session->effort ?? $driver->defaultEffort();

        if ($session !== null) {
            $departing = $this->lockedAgentSessionResolver->one($session->id)->resolve();

            $switch = $this->sessionSwitchResolver->for($departing)->optional()->resolve()->getOrCall(
                static fn () => SessionSwitch::create($departing),
            );

            $switch->remember($driver->key(), $account->id, $command->model, $effort);
            $this->stops->stop($departing);

            return;
        }

        $this->sessions->start($agent, $driver->key(), $account->id, $command->model, $effort);
    }

    private function changeableSession(Agent $agent): AgentSession|null
    {
        $session = $this->agentSessionResolver->liveFor($agent->id)->optional()->resolve()->getOrElse(null);
        $this->assertChangeable($session);

        return $session;
    }
}
