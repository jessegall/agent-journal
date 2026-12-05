<?php

declare(strict_types=1);

namespace App\Http\Pages\Home\Sources;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Http\Pages\Home\Contracts\HomeSource;
use App\Http\Pages\Home\Data\HomeFigureData;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Processes\Enums\Tone;
use App\Sessions\Models\SessionTurn;
use Carbon\CarbonImmutable;

/**
 * Home's view of the agents: one whose last turn failed needs the owner, and the week counts the turns they ran.
 */
final readonly class AgentsHomeSource implements HomeSource
{
    private const int FAILED_SHOWN_LIMIT = 3;

    public function needs(): array
    {
        $failed = AgentSession::query()->failedRecentFirst()->limit(self::FAILED_SHOWN_LIMIT)->get();
        $agentIds = $failed->pluck('agent_id')->all();
        $names = Agent::query()->whereKey($agentIds)->limit(count($agentIds))->pluck('name', 'id')->all();
        $needs = [];

        foreach ($failed as $session) {
            $needs[] = $this->needOf($session, $names);
        }

        return $needs;
    }

    public function figures(): array
    {
        $weekStart = CarbonImmutable::now()->startOfWeek();
        $turns = SessionTurn::query()->createdSince($weekStart)->count();

        return [new HomeFigureData((string) $turns, 'agent turns')];
    }

    /**
     * @param  array<string, string>  $names  each agent's name by its id
     */
    private function needOf(AgentSession $session, array $names): HomeNeedData
    {
        $resource = $session->asResource();
        $name = $names[$resource->agentId];
        $address = route('agents.agent', ['agent' => $resource->agentId], false);

        return new HomeNeedData(
            "{$name} stopped on an error",
            "{$resource->turnFailure}",
            'Open',
            $address,
            Tone::Danger,
        );
    }
}
