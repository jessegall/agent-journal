<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Agents\AgentsStore;
use Domain\Agents\Http\Requests\AgentRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The Delete action of an agent's reader.
 */
final readonly class DeleteAgentController
{
    public function __construct(
        private AgentsStore $agents,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Deletes the agent and goes to the agents list, saying it is gone.
     */
    public function __invoke(AgentRequest $request): RedirectResponse
    {
        $agent = $request->record()->asResource();
        $this->agents->delete($this->current->actor(), $agent->id);
        $list = route('agents.index');

        return $this->responder->toWithNotice($list, $agent->deletedNotice());
    }
}
