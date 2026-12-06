<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Data\AgentSessionListItemData;
use App\Agents\Models\AgentSession;
use App\Drivers\DriverService;
use App\Http\Pages\Resolver;
use App\Http\Requests\Agents\AgentsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * Every session the agent the address names ran under, newest first.
 *
 * @extends Resolver<list<AgentSessionListItemData>>
 */
#[Scoped]
final class AgentSessionItemsResolver extends Resolver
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
        $sessions = AgentSession::findHistoryOf($this->request->targetId());

        return array_map($this->itemOf(...), $sessions);
    }

    private function itemOf(AgentSession $session): AgentSessionListItemData
    {
        $resource = $session->asResource();
        $driverLabel = $this->drivers->get($resource->driverKey)->label();

        return AgentSessionListItemData::fromSession($resource, $driverLabel);
    }
}
