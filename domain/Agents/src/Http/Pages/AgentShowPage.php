<?php

declare(strict_types=1);

namespace Domain\Agents\Http\Pages;

use Domain\Agents\Http\Layouts\AgentsPageLayout;
use Illuminate\Http\Request;

/**
 * One agent beside the list. Opening it changes nothing.
 */
final class AgentShowPage extends AgentsPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->agentId($request);
    }

    protected function props(Request $request): array
    {
        $agent = $this->agents->findOrFail($this->agentId($request));

        return ['target' => $agent->asResource()];
    }

    /**
     * The id of the agent the route names.
     */
    private function agentId(Request $request): string
    {
        return (string) $request->route('agent');
    }
}
