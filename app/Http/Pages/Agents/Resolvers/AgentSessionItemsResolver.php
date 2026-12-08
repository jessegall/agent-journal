<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Data\AgentSessionListItemData;
use App\Agents\Models\AgentSession;
use App\Drivers\DriverService;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Agents\AgentsRequest;
use App\Resolvers\Agents\SessionHistoryResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Every session the agent the address names ran under, newest first.
 *
 * @extends PageDataResolver<list<AgentSessionListItemData>>
 */
#[Scoped]
final class AgentSessionItemsResolver extends PageDataResolver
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
