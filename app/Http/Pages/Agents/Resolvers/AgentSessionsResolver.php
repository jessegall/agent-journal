<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents\Resolvers;

use App\Agents\Data\AgentSessionRowData;
use App\Agents\Models\AgentSession;
use App\Drivers\DriverService;
use App\Http\Pages\Resolver;
use App\Http\Requests\Agents\AgentsRequest;

/**
 * Every session the agent the address names ran under, newest first.
 *
 * @extends Resolver<list<AgentSessionRowData>>
 */
final class AgentSessionsResolver extends Resolver
{
    public function __construct(
        private readonly AgentsRequest $request,
        private readonly DriverService $drivers,
    ) {}

    /**
     * @return list<AgentSessionRowData>
     */
    public function resolve(): array
    {
        $sessions = AgentSession::findHistoryOf($this->request->targetId());

        return array_map($this->rowOf(...), $sessions);
    }

    private function rowOf(AgentSession $session): AgentSessionRowData
    {
        $resource = $session->asResource();
        $driverLabel = $this->drivers->get($resource->driverKey)->label();

        return AgentSessionRowData::fromSession($resource, $driverLabel);
    }
}
