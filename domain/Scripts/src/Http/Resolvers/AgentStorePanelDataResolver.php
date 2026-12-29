<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Http\Support\ViewerTimeZone;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Http\Requests\AgentRequest;
use Override;

/**
 * What scripts keep for one agent, for the Store panel of the agent, each with the script behind it.
 */
final readonly class AgentStorePanelDataResolver extends ActorStorePanelDataResolver
{
    public function __construct(private AgentRequest $request, private AgentsApi $agents, ViewerTimeZone $zone)
    {
        parent::__construct($zone);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function actorId(): string
    {
        return $this->agent()->actorId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('scripts.agent_store_panel.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyLine(): string
    {
        return __('scripts.agent_store_panel.empty_line');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function clearQuestion(): string
    {
        return __('scripts.agent_store_panel.clear_question', ['agent' => $this->agent()->name]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function clearHref(): string
    {
        return route('agents.store.clear', ['agent' => $this->request->recordId()]);
    }

    /**
     * The agent the page is about, read once through its domain.
     */
    private function agent(): AgentContract
    {
        return $this->agents->findOrFailById($this->request->recordId());
    }
}
