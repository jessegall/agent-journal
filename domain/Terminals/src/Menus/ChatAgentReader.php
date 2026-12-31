<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\WebAccessReader;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\ContextSizeReader;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the agent of a terminal conversation and what it runs on: its driver, account, model and effort.
 */
#[Scoped]
final readonly class ChatAgentReader
{
    public function __construct(
        private AgentsApi $agents,
        private AccountProviderRegistry $providers,
        private WebAccessReader $webAccess,
        private ContextSizeReader $sizes,
        private Settings $settings,
    ) {}

    /**
     * The agent of the conversation.
     */
    public function agentOf(TerminalChatResource $chat): AgentContract
    {
        return $this->agents->findFirst(AgentFilters::forActors($chat->agentActorId))->get();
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
     * The agent's account, model and effort, with the driver its driver runs.
     */
    public function selectionOf(AgentContract $agent): StartSelection
    {
        return StartSelection::ofAgent($agent, $this->providers->ofDriver($agent->driver));
    }

    /**
     * What was chosen last for the agent, which it may still have to start again for.
     */
    public function chosenOf(AgentContract $agent): StartSelection
    {
        return $agent->nextChoice
            ->map(StartSelection::ofChoice(...))
            ->getOrCall(fn (): StartSelection => $this->selectionOf($agent));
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
     * The driver, account, model and effort the conversation's agent runs on, the window it compacts at, 0 for one its
     * driver finds itself and none while nobody knows it, its driver's own flags: to skip permission questions and to
     * go without the web, and the models to go on with when its own does not answer.
     *
     * @param  TerminalChatResource  $chat
     * @return array<string, string>
     */
    public function valuesOf(TerminalChatResource $chat): array
    {
        $agent = $this->agentOf($chat);
        $provider = $this->providers->ofDriver($agent->driver);
        $values = $this->selectionOf($agent)->values();

        $window = $this->sizes->ofActor($agent->actorId)->tokens;

        if ($window > 0) {
            $values['compactWindow'] = (string) $window;
        } elseif ($agent->usedCompactWindow->isDefined()) {
            $values['compactWindow'] = '0';
        }

        foreach ($provider->skipFlagWhen($chat->skipsPermissions) as $skipFlag) {
            $values['skipFlag'] = $skipFlag;
        }

        foreach ($provider->webFlagWhen($this->webAccess->allowsWeb($chat->agentActorId)) as $webFlag) {
            $values['webFlag'] = $webFlag;
        }

        $otherModels = $provider->models()->keysBesides($agent->model, $this->settings);

        $values['otherModels'] = implode(',', $otherModels);

        return $values;
    }

    /**
     * The provider of the driver the conversation's agent runs on.
     */
    public function providerOf(TerminalChatResource $chat): AccountProvider
    {
        return $this->providers->ofDriver($this->agentOf($chat)->driver);
    }

    /**
     * The name of the driver the conversation's agent runs on.
     */
    public function driverLabelOf(TerminalChatResource $chat): string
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
