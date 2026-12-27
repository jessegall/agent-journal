<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Data\TerminalAgentStartData;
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
        $held = $this->accounts->findMany(AccountFilters::offeredTo($provider, $ownerId));

        foreach ($held as $account) {
            if ($this->logins->setupTokenOf($account->id, $provider)->isDefined()) {
                return $account->id;
            }
        }

        return $this->localAccounts->idFor($ownerId, $provider);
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
