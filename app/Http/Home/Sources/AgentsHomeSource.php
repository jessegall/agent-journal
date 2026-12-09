<?php

declare(strict_types=1);

namespace App\Http\Home\Sources;

use App\Agents\Models\AgentSession;
use App\Http\Pages\Home\Contracts\HomeSource;
use App\Http\Pages\Home\Data\HomeFigureData;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

/**
 * Home's view of the agents: one whose last turn failed needs the owner, and the week counts the turns they ran.
 */
final readonly class AgentsHomeSource implements HomeSource
{
    private const int FAILED_SHOWN_LIMIT = 3;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        #[Resolver]
        private AgentResolver $agent,

    ) {}

    public function needs(): array
    {
        $failed = $this->session->failedRecentFirst(self::FAILED_SHOWN_LIMIT)->many()->resolve();
        $agentIds = [...$failed->map(static fn (AgentSession $session) => $session->agent_id)->values()];
        $names = $this->agent->namesById($agentIds)->resolve();
        $needs = [];

        foreach ($failed as $session) {
            $needs[] = HomeNeedData::needOf($session, $names);
        }

        return $needs;
    }

    public function figures(): array
    {
        $weekStart = CarbonImmutable::now()->startOfWeek();
        $turns = $this->session->turnCountSince($weekStart)->resolve();

        return [new HomeFigureData((string) $turns, 'agent turns')];
    }
}
