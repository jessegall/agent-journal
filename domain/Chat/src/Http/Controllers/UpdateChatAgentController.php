<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Options\Option;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Requests\UpdateChatAgentRequest;
use Domain\Chat\Support\AgentAccountReader;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Lets the agent of a chat go on with another account, model or effort, from its next turn on.
 */
final readonly class UpdateChatAgentController
{
    public function __construct(
        private ChatAgentReader $chatAgents,
        private AgentAccountReader $accounts,
        private AgentsApi $agents,
        private Redirector $redirect,
    ) {}

    /**
     * Saves the choices and goes back; not found for an account the chat's agent is not offered.
     */
    public function __invoke(ChatRequest $chat, UpdateChatAgentRequest $choices): RedirectResponse
    {
        $agent = $this->chatAgents->agentOf($chat->record())->getOrCall(static fn (): never => abort(404));
        $offered = Option::fromValue($this->accounts->accountsFor($agent)->firstWhere('id', $choices->accountId()));
        $account = $offered->getOrCall(static fn (): never => abort(404));

        $this->agents->switchAccount($agent->id, $account->id, $choices->modelKey(), $choices->effortKey());

        return $this->redirect->back();
    }
}
