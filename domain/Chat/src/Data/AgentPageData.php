<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Domain\Chat\Enums\ScrollReadStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of the chat list, the agents whose chat with the viewer moved most recently first, and where the next page
 * starts; none after the last page.
 */
#[TypeScript]
final class AgentPageData extends Data
{
    /**
     * @param  list<AgentOptionData>  $agents
     */
    public function __construct(
        #[DataCollectionOf(AgentOptionData::class)]
        public readonly array $agents,
        public readonly AgentPageCursorData|Optional $next,
        public readonly ScrollReadStatus|Optional $status,
        public readonly AgentChoiceScopeData|Optional $scope,
        public readonly int|Optional $requestId,
    ) {}

    /**
     * The listed agent with this id, or null when the page does not list it.
     */
    public function agentWithId(string $agentId): AgentOptionData|null
    {
        foreach ($this->agents as $agent) {
            if ($agent->id === $agentId) {
                return $agent;
            }
        }

        return null;
    }
}
