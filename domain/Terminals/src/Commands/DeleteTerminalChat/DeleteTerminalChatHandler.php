<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DeleteTerminalChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Options\Option;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;

#[Handles(DeleteTerminalChatCommand::class)]
final readonly class DeleteTerminalChatHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Deletes the chat's tie to the terminal and puts its agent on an account the journal holds, as the account of the
     * user's machine holds no login a container can use.
     */
    public function handle(TerminalChat $terminalChat): void
    {
        $agent = $this->agents->findMany(AgentFilters::forActors($terminalChat->agent_actor_id))->sole();
        $provider = Account::query()->findOrFail($agent->accountId)->provider;

        $account = Option::fromValue($this->agents->accountsFor($agent->actorId, $provider)->first())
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
