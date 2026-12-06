<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Agents\Models\Agent;
use App\Http\Pages\Resolver;
use App\Sessions\Contracts\AgentCatalogue;
use Domain\Documents\Http\Requests\DocumentFeedbackRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The agent asked for feedback on a document, among the agents the viewer may see.
 *
 * @extends Resolver<Agent>
 */
#[Scoped]
final class FeedbackAgentResolver extends Resolver
{
    public function __construct(
        private readonly DocumentFeedbackRequest $request,
        private readonly AgentCatalogue $agents,
    ) {}

    protected function resolveValue(): Agent
    {
        return $this->agents->visibleAgent($this->request->agentId());
    }
}
