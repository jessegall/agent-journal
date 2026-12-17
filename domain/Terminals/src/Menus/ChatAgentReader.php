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
        $chatActorIds = array_map(self::agentActorIdOf(...), $chats);
        $unique = array_unique($chatActorIds);
        $actorIds = array_values($unique);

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
        $accountIds = self::accountIdsOf($agents);
        $accounts = Account::query()->findMany($accountIds)->keyBy('id');
        $selections = [];

        foreach ($agents as $key => $agent) {
            $provider = $accounts[$agent->account_id]->provider;

            $selections[$key] = StartSelection::ofAgent($agent, $provider);
        }

        return $selections;
    }

    /**
     * The program, account, model and effort the conversation's agent runs on, and its program's own flag to skip
     * permission questions when the chat was started without them, as a new chat starts with it.
     *
     * @param  TerminalChat  $chat
     * @return array<string, string>
     */
    public function valuesOf(TerminalChat $chat): array
    {
        $selection = $this->selectionOf($this->agentOf($chat));
        $skipFlag = $this->providers->of($selection->program)->skipFlagWhen($chat->skips_permissions);

        return [
            ...$selection->values(),
            'skipFlag' => $skipFlag,
        ];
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
     * The ids of the accounts the agents run on, each once.
     *
     * @param  array<string, Agent>  $agents
     * @return list<string>
     */
    private static function accountIdsOf(array $agents): array
    {
        $agentAccountIds = array_map(self::accountIdOf(...), $agents);
        $uniqueAccounts = array_unique($agentAccountIds);

        return array_values($uniqueAccounts);
    }

    /**
     * The account the agent runs on.
     */
    private static function accountIdOf(Agent $agent): string
    {
        return $agent->account_id;
    }
}
