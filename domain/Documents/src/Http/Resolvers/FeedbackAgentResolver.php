<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Agents\Models\Agent;
use App\Sessions\Contracts\AgentCatalogue;
use App\Support\Resolver\AbstractResolver;
use Domain\Documents\Http\Requests\DocumentFeedbackRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The agent asked for feedback on a document, among the agents the viewer may see.
 *
 * @extends AbstractResolver<Agent>
 */
#[Scoped]
final class FeedbackAgentResolver extends AbstractResolver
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
