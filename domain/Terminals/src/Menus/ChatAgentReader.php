<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Models\TerminalChat;

/**
 * Reads the agent of a terminal conversation and what it runs on: its program, account, model and effort.
 */
final readonly class ChatAgentReader
{
    public function __construct(private AgentsApi $agents, private AccountProviderRegistry $providers) {}

    /**
     * The agent of the conversation.
     */
    public function agentOf(TerminalChat $chat): Agent
    {
        return $this->agents->forActorIds([$chat->agent_actor_id])->sole();
    }

    /**
     * The agents of the conversations, read at once, by the id of their actor.
     *
     * @param  array<int, TerminalChat>  $chats
     * @return array<string, Agent>
     */
    public function agentsOf(array $chats): array
    {
        $actorIds = array_values(array_unique(array_map(self::agentActorIdOf(...), $chats)));

        return $this->agents->forActorIds($actorIds)->keyBy('actor_id')->all();
    }

    /**
     * The agent's account, model and effort, with the program of its account.
     */
    public function selectionOf(Agent $agent): StartSelection
    {
        $account = Account::query()->findOrFail($agent->account_id);

        return StartSelection::ofAgent($agent, $account->provider);
    }

    /**
     * What each agent runs on, its accounts read at once, by the same keys as the agents.
     *
     * @param  array<string, Agent>  $agents
     * @return array<string, StartSelection>
     */
    public function selectionsOf(array $agents): array
    {
        $accountIds = array_values(array_unique(array_map(self::accountIdOf(...), $agents)));
        $accounts = Account::query()->findMany($accountIds)->keyBy('id');
        $selections = [];

        foreach ($agents as $key => $agent) {
            $provider = $accounts[$agent->account_id]->provider;

            $selections[$key] = StartSelection::ofAgent($agent, $provider);
        }

        return $selections;
    }

    /**
     * The program, account, model and effort the conversation's agent runs on.
     *
     * @param  TerminalChat  $chat
     * @return array<string, string>
     */
    public function valuesOf(TerminalChat $chat): array
    {
        return $this->selectionOf($this->agentOf($chat))->values();
    }

    /**
     * The name of the program the conversation's agent runs on.
     */
    public function programLabelOf(TerminalChat $chat): string
    {
        $program = $this->selectionOf($this->agentOf($chat))->program;

        return $this->providers->of($program)->label();
    }

    /**
     * The actor of the conversation's agent.
     */
    private static function agentActorIdOf(TerminalChat $chat): string
    {
        return $chat->agent_actor_id;
    }

    /**
     * The account the agent runs on.
     */
    private static function accountIdOf(Agent $agent): string
    {
        return $agent->account_id;
    }
}
