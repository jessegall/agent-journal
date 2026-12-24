<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Scripts\Commands\DeleteActorScriptStoreValues\DeleteActorScriptStoreValuesCommand;
use Domain\Scripts\Http\Requests\AgentStoreClearRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Clears what scripts keep for one agent, and goes back to its Store panel.
 */
#[Policy(Agent::class, Authorize::Update)]
final readonly class ClearAgentStoreController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
        private AgentsApi $agents,
    ) {}

    /**
     * Clears the store of the agent.
     */
    public function __invoke(AgentStoreClearRequest $request): RedirectResponse
    {
        $this->clearStoreOf($this->agents->findOrFailById($request->recordId()));

        return $this->responder->backWithNotice(__('scripts.controllers.clear_agent_store.done'));
    }

    /**
     * Removes what scripts keep for the agent.
     */
    private function clearStoreOf(AgentContract $agent): void
    {
        $this->commands->dispatch(new DeleteActorScriptStoreValuesCommand($agent->actorId));
    }
}
