<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Agents\Models\Agent;
use App\Http\Pages\Resolver;
use App\Sessions\Contracts\AgentDirectory;
use Domain\Documents\Http\Requests\DocumentFeedbackRequest;

/**
 * The agent asked for feedback on a document, among the agents the viewer may see.
 *
 * @extends Resolver<Agent>
 */
final class FeedbackAgentResolver extends Resolver
{
    public function __construct(
        private readonly DocumentFeedbackRequest $request,
        private readonly AgentDirectory $agents,
    ) {}

    public function resolve(): Agent
    {
        return $this->agents->visibleAgent($this->request->agentId());
    }
}
