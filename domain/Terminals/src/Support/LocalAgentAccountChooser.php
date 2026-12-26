<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Str;

/**
 * Chooses the account a child agent on the user's machine works on: one the journal holds whose token signs in
 * anywhere, or else the user's own login there.
 */
final readonly class LocalAgentAccountChooser
{
    public function __construct(
        private AgentsApi $agents,
        private CommandBus $commands,
        private CurrentActor $current,
        private LoginFileWriter $logins,
        private DriverRunStore $runs,
    ) {}

    /**
     * The account a new child agent of the user starts on: the newest with a setup token that the user may use, or else
     * their local one.
     */
    public function idFor(string $ownerId, AccountProvider $provider): string
    {
        $held = Account::query()->offeredTo($provider, [$ownerId])->get();

        foreach ($held as $account) {
            if ($this->logins->setupTokenOf($account->id, $provider)->isDefined()) {
                return $account->id;
            }
        }

        return $this->localIdOf($ownerId, $provider);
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
        $account = Account::query()->findOrFail($agent->accountId);

        if ($account->isLocal()) {
            return;
        }

        $localId = $this->localIdOf($chat->owner_id, $account->provider);
        $model = $agent->model->key();
        $effort = $agent->effort->key();

        $this->current->actingAs(
            $chat->owner_id,
            fn () => $this->agents->switchAccount($agent->id, $localId, $model, $effort),
        );
    }

    /**
     * The user's account of the driver's login on this machine, made when they have none yet.
     */
    private function localIdOf(string $ownerId, AccountProvider $provider): string
    {
        foreach (Account::query()->localOf($ownerId, $provider)->option() as $account) {
            return $account->id;
        }

        $accountId = (string) Str::ulid();

        $this->current->actingAs($ownerId, fn (): mixed => $this->commands->dispatch(
            new CreateLocalAccountCommand($accountId, CreateLocalAccountData::new($provider)),
        ));

        return $accountId;
    }
}
