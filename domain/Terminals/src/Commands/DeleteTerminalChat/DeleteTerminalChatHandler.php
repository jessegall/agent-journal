<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\DeleteTerminalChat;

use App\Engine\Actors\ActorResolver;
use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Commands\SwitchAgentAccount\SwitchAgentAccountCommand;
use Domain\Core\Agents\Data\SwitchAgentAccountData;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Exceptions\TerminalChatRefused;
use Domain\Terminals\Models\TerminalChat;
use Generator;

#[Handles(DeleteTerminalChatCommand::class)]
final readonly class DeleteTerminalChatHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents, private ActorResolver $actors) {}

    /**
     * Deletes the chat's tie to the terminal and puts its agent on an account the journal holds, as the account of the
     * user's machine holds no login a container can use.
     *
     * @param  TerminalChat  $terminalChat
     * @return Generator<int, AtomicCommandBatch, mixed, void>
     */
    public function handle(TerminalChat $terminalChat): Generator
    {
        $agent = $this->agents->forActor($this->actors->actorOf($terminalChat->agent_actor_id))->get();
        $provider = Account::query()->findOrFail($agent->account_id)->provider;

        $account = Account::query()
            ->heldFor($provider)
            ->newestFirst()
            ->option()
            ->getOrThrow(TerminalChatRefused::accountMissing($provider->label()));

        $terminalChat->delete();

        yield $this->atomic($this->switchOf($agent, $account));
    }

    /**
     * Puts the agent on the account with the model and effort it has.
     *
     * @param  Agent  $agent
     * @param  Account  $account
     * @return Generator<int, SwitchAgentAccountCommand, mixed, void>
     */
    private function switchOf(Agent $agent, Account $account): Generator
    {
        $data = SwitchAgentAccountData::from(['model' => $agent->model->key(), 'effort' => $agent->effort->key()]);

        yield $this->agents->switchAccountCommand($agent->id, $account->id, $data);
    }
}
