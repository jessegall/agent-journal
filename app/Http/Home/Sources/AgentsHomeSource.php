<?php

declare(strict_types=1);

namespace App\Http\Home\Sources;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Http\Pages\Home\Contracts\HomeSource;
use App\Http\Pages\Home\Data\HomeFigureData;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Processes\Enums\Tone;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

/**
 * Home's view of the agents: one whose last turn failed needs the owner, and the week counts the turns they ran.
 */
final readonly class AgentsHomeSource implements HomeSource
{
    private const int FAILED_SHOWN_LIMIT = 3;

    public function __construct(
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private AgentResolver $agentResolver,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
    ) {}

    public function needs(): array
    {
        $failed = $this->agentSessionResolver->failedRecentFirst(self::FAILED_SHOWN_LIMIT)->many()->resolve();
        $agentIds = array_values($failed->map(static fn (AgentSession $session) => $session->agent_id)->all());
        $names = $this->agentResolver->namesById($agentIds)->resolve();
        $needs = [];

        foreach ($failed as $session) {
            $needs[] = $this->needOf($session, $names);
        }

        return $needs;
    }

    public function figures(): array
    {
        $weekStart = CarbonImmutable::now()->startOfWeek();
        $turns = $this->sessionTurnResolver->countCreatedSince($weekStart)->resolve();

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
