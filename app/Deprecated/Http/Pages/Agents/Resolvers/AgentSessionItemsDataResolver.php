<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents\Resolvers;

use App\Agents\Data\AgentSessionListItemData;
use App\Agents\Models\AgentSession;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Agents\AgentsRequest;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Pages\Agents\Resolvers\SessionHistoryResolver;

/**
 * Every session the agent the address names ran under, newest first.
 *
 * @extends PageDataResolver<list<AgentSessionListItemData>>
 */
#[Scoped]
final class AgentSessionItemsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly DriverService $drivers,
    ) {}

    /**
     * @return list<AgentSessionListItemData>
     */
    protected function resolveValue(): array
    {
        $sessions = SessionHistoryResolver::ofAgent($this->request->targetId())->resolve();

        return array_map($this->itemOf(...), $sessions);
    }

    private function itemOf(AgentSession $session): AgentSessionListItemData
    {
        $resource = $session->asResource();
        $driverLabel = $this->drivers->get($resource->driverKey)->label();

        return AgentSessionListItemData::fromSession($resource, $driverLabel);
    }
}
