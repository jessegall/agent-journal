<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DeleteTerminalChat;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;

#[Handles(DeleteTerminalChatCommand::class)]
final readonly class DeleteTerminalChatHandler extends CommandHandler
{
    public function __construct(
        private AgentsApi $agents,
        private ActorUserReader $users,
        private AccountsApi $accounts,
    ) {}

    /**
     * Deletes the chat's tie to the terminal and puts its agent on an account the journal holds, as the account of the
     * user's machine holds no login a container can use. Of an agent that is deleted only the tie is left.
     */
    public function handle(TerminalChat $terminalChat): void
    {
        $found = $this->agents->findFirst(AgentFilters::forActors($terminalChat->agent_actor_id));

        if ($found->isEmpty()) {
            $terminalChat->delete();

            return;
        }

        $agent = $found->get();
        $provider = $this->accounts->findOrFailById($agent->accountId)->provider;

        $userId = $this->users->userIdOf($agent->actorId);
        $offered = AccountFilters::offeredTo($provider, $userId, new Some($agent->accountId));

        $account = $this->accounts->findFirst($offered)
            ->getOrThrow(TerminalChatRefused::accountMissing($provider->label()));

        $terminalChat->delete();

        $this->agents->switchAccount(
            $agent->id,
            $account->id,
            model: $agent->model->key(),
            effort: $agent->effort->key(),
            isHandover: true,
        );
    }
}
