<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Reads the agent of a terminal conversation and what it runs on: its program, account, model and effort.
 */
final readonly class ChatAgentReader
{
    public function __construct(private AgentsApi $agents, private AccountProviderRegistry $providers) {}

    /**
     * The agent of the conversation.
     */
    public function agentOf(TerminalChatResource $chat): AgentContract
    {
        return $this->agents->findMany(AgentFilters::forActors($chat->agentActorId))->sole();
    }

    /**
     * The agents of the conversations, read at once, by the id of their actor.
     *
     * @param  array<int, TerminalChat>  $chats
     * @return array<string, AgentContract>
     */
    public function agentsOf(array $chats): array
    {
        $chatActorIds = array_map(self::agentActorIdOf(...), $chats);
        $unique = array_unique($chatActorIds);
        $actorIds = array_values($unique);

        return $this->agents->findMany(AgentFilters::forActors($actorIds))->keyBy('actorId')->all();
    }

    /**
     * The agent's account, model and effort, with the program its driver runs.
     */
    public function selectionOf(AgentContract $agent): StartSelection
    {
        return StartSelection::ofAgent($agent, $this->providers->ofDriver($agent->driver));
    }

    /**
     * What each agent runs on, by the same keys as the agents.
     *
     * @param  array<string, AgentContract>  $agents
     * @return array<string, StartSelection>
     */
    public function selectionsOf(array $agents): array
    {
        return array_map($this->selectionOf(...), $agents);
    }

    /**
     * The program, account, model and effort the conversation's agent runs on, and its program's own flag to skip
     * permission questions when the chat was started without them, as a new chat starts with it.
     *
     * @param  TerminalChatResource  $chat
     * @return array<string, string>
     */
    public function valuesOf(TerminalChatResource $chat): array
    {
        $agent = $this->agentOf($chat);
        $values = $this->selectionOf($agent)->values();

        foreach ($this->providers->ofDriver($agent->driver)->skipFlagWhen($chat->skipsPermissions) as $skipFlag) {
            $values['skipFlag'] = $skipFlag;
        }

        return $values;
    }

    /**
     * The name of the program the conversation's agent runs on.
     */
    public function programLabelOf(TerminalChatResource $chat): string
    {
        $agent = $this->agentOf($chat);

        return $this->providers->ofDriver($agent->driver)->label();
    }

    /**
     * The actor of the conversation's agent.
     */
    private static function agentActorIdOf(TerminalChat $chat): string
    {
        return $chat->agent_actor_id;
    }
}
