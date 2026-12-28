<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Models\TerminalChat;

/**
 * Chooses the account a child agent on the user's machine works on: one the journal holds whose token signs in
 * anywhere, or else the user's own login there.
 */
final readonly class LocalAgentAccountChooser
{
    public function __construct(
        private AgentsApi $agents,
        private CurrentActor $current,
        private LocalAccounts $localAccounts,
        private LoginFileWriter $logins,
        private DriverRunStore $runs,
        private AccountsApi $accounts,
    ) {}

    /**
     * The account a new child agent of the user starts on: the newest with a setup token that the user may use, or else
     * their local one.
     */
    public function idFor(string $ownerId, AccountProvider $provider): string
    {
        return $this->heldFor($ownerId, $provider)
            ->getOrCall(fn (): string => $this->localAccounts->idFor($ownerId, $provider));
    }

    /**
     * The account an agent of the user works on at a machine they connected: the one chosen, or else the newest of the
     * journal, refused when that does not sign in there. A provider whose logins only work where they were made works on
     * the user's own login there, whatever was chosen.
     *
     * @param  string  $ownerId
     * @param  AccountProvider  $provider
     * @param  Option<string>  $chosen
     * @return string
     */
    public function idOnMachine(string $ownerId, AccountProvider $provider, Option $chosen = new None()): string
    {
        if (! $provider->signIn()->worksOnOtherMachines()) {
            return $this->localAccounts->idFor($ownerId, $provider);
        }

        $signsIn = fn (string $accountId): bool => $this->logins->setupTokenOf($accountId, $provider)->isDefined();

        return $chosen
            ->orElse($this->heldFor($ownerId, $provider))
            ->filter($signsIn)
            ->getOrThrow(MachineRefused::accountMissing($provider->label()));
    }

    /**
     * Moves the child agent to its user's local account, for a terminal that signs in with that alone.
     */
    public function moveToLocal(TerminalAgentStartData $start): void
    {
        foreach ($this->runs->findFirst(DriverRunFilters::byToken($start->token)) as $run) {
            TerminalChat::query()->forRun($run->id)->option()->forAll($this->moveChatToLocal(...));
        }
    }

    /**
     * The newest account of the journal the user may use whose login signs in on any machine.
     *
     * @param  string  $ownerId
     * @param  AccountProvider  $provider
     * @return Option<string>
     */
    private function heldFor(string $ownerId, AccountProvider $provider): Option
    {
        $held = $this->accounts->findMany(AccountFilters::offeredTo($provider, $ownerId));

        $signsIn = fn (AccountContract $account): bool => (
            $this->logins->setupTokenOf($account->id, $provider)->isDefined()
        );

        return Option::fromValue($held->first($signsIn))
            ->map(static fn (AccountContract $account): string => $account->id);
    }

    /**
     * Moves the child agent of the chat to its user's local account, unless it works on one already.
     */
    private function moveChatToLocal(TerminalChat $chat): void
    {
        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();
        $account = $this->accounts->findOrFailById($agent->accountId);

        if ($account->isLocal) {
            return;
        }

        $localId = $this->localAccounts->idFor($chat->owner_id, $account->provider);
        $model = $agent->model->key();
        $effort = $agent->effort->key();

        $this->current->actingAs(
            $chat->owner_id,
            fn () => $this->agents->switchAccount($agent->id, $localId, $model, $effort),
        );
    }
}
