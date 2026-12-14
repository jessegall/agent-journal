<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use Domain\Core\Agents\Http\Requests\AgentRequest;
use Override;

/**
 * What scripts keep for one agent, for the Store panel of the agent, each with the script behind it.
 */
final readonly class AgentStorePanelDataResolver extends ActorStorePanelDataResolver
{
    public function __construct(private AgentRequest $request) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function actorId(): string
    {
        return $this->request->record()->actor_id;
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
        return __('scripts.agent_store_panel.clear_question', ['agent' => $this->request->record()->name]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function clearHref(): string
    {
        return route('agents.store.clear', ['agent' => $this->request->recordId()]);
    }
}
