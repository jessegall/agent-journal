<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DeleteTerminalChat;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;

#[Handles(DeleteTerminalChatCommand::class)]
final readonly class DeleteTerminalChatHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents, private ActorResolver $actors) {}

    /**
     * Deletes the chat's tie to the terminal and puts its agent on an account the journal holds, as the account of the
     * user's machine holds no login a container can use.
     */
    public function handle(TerminalChat $terminalChat): void
    {
        $agent = $this->agents->forActor($this->actors->actorOf($terminalChat->agent_actor_id))->get();
        $provider = Account::query()->findOrFail($agent->account_id)->provider;

        $account = Account::query()
            ->heldFor($provider)
            ->newestFirst()
            ->option()
            ->getOrThrow(TerminalChatRefused::accountMissing($provider->label()));

        $terminalChat->delete();

        $data = SwitchAgentAccountData::from([
            'model' => $agent->model->key(),
            'effort' => $agent->effort->key(),
            'isHandover' => true,
        ]);

        $this->agents->switchAccount($agent->id, $account->id, $data);
    }
}
