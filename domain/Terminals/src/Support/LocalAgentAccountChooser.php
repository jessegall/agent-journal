<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\AccountChooser;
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
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Container\Attributes\Scoped;

/**
 * Chooses the account a child agent on the user's machine works on: one the journal holds whose token signs in
 * anywhere, or else the user's own login there.
 */
#[Scoped]
final readonly class LocalAgentAccountChooser
{
    public function __construct(
        private AgentsApi $agents,
        private CurrentActor $current,
        private LocalAccounts $localAccounts,
        private LoginFileWriter $logins,
        private DriverRunStore $runs,
        private AccountsApi $accounts,
        private AccountChooser $chooser,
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

        return $chosen
            ->orElse($this->heldFor($ownerId, $provider))
            ->filter($this->hasSetupToken(?, $provider))
            ->getOrThrow(MachineStartRefused::accountMissing($provider->label()));
    }

    /**
     * The accounts of the provider an agent of the user could work on at the user's own machine, in the order they are
     * taken: the journal's whose login signs in anywhere, or else the user's login there.
     *
     * @param  string  $ownerId
     * @param  AccountProvider  $provider
     * @return list<AccountContract>
     */
    public function accountsOnMachine(string $ownerId, AccountProvider $provider): array
    {
        $local = $this->accounts->findMany(AccountFilters::localOf($ownerId, $provider))->values()->all();

        if (! $provider->signIn()->worksOnOtherMachines()) {
            return $local;
        }

        return $this->heldSigningIn($ownerId, $provider);
    }

    /**
     * The accounts a new child agent of the user could start on beside their terminal: the journal's with a setup token,
     * or else their local one.
     *
     * @param  string  $ownerId
     * @param  AccountProvider  $provider
     * @return list<AccountContract>
     */
    public function accountsBeside(string $ownerId, AccountProvider $provider): array
    {
        $held = $this->heldSigningIn($ownerId, $provider);

        if ($held !== []) {
            return $held;
        }

        return $this->accounts->findMany(AccountFilters::localOf($ownerId, $provider))->values()->all();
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
        $accounts = $this->heldSigningIn($ownerId, $provider);

        return $this->chooser->chosen([$accounts])->map(static fn (AccountContract $account): string => $account->id);
    }

    /**
     * The accounts of the journal the user may use whose login signs in on any machine, the newest first.
     *
     * @param  string  $ownerId
     * @param  AccountProvider  $provider
     * @return list<AccountContract>
     */
    private function heldSigningIn(string $ownerId, AccountProvider $provider): array
    {
        return $this->accounts->findMany(AccountFilters::offeredTo($provider, $ownerId))
            ->filter($this->signsInAnywhere(?, $provider))
            ->values()
            ->all();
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

    /**
     * Whether the account has a setup token for the provider.
     */
    private function hasSetupToken(string $accountId, AccountProvider $provider): bool
    {
        return $this->logins->setupTokenOf($accountId, $provider)->isDefined();
    }

    /**
     * Whether the login of the account signs in on any machine.
     */
    private function signsInAnywhere(AccountContract $account, AccountProvider $provider): bool
    {
        return $this->hasSetupToken($account->id, $provider);
    }
}
