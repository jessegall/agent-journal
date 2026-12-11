<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Agents\AgentsStore;
use Domain\Agents\Http\Requests\UpdateAgentRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The Rename action of an agent's reader.
 */
final readonly class UpdateAgentController
{
    public function __construct(
        private AgentsStore $agents,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Renames the agent and goes back to the page, saying it is saved.
     */
    public function __invoke(UpdateAgentRequest $request): RedirectResponse
    {
        $updated = $this->agents->update($this->current->actor(), $request->recordId(), $request->update());

        return $this->responder->backWithNotice($updated->savedNotice());
    }
}
