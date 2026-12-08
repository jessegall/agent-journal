<?php

declare(strict_types=1);

namespace App\Http\Home\Sources;

use App\Agents\Models\AgentSession;
use App\Http\Pages\Home\Contracts\HomeSource;
use App\Http\Pages\Home\Data\HomeFigureData;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Processes\Enums\Tone;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\FailedSessionResolver;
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

    ) {}

    public function needs(): array
    {
        $failed = FailedSessionResolver::atMost(self::FAILED_SHOWN_LIMIT)->resolve();

        return [...$failed->map(self::needOf(...))];
    }

    public function figures(): array
    {
        $weekStart = CarbonImmutable::now()->startOfWeek();
        $turns = $this->session->turnCountSince($weekStart)->resolve();

        return [new HomeFigureData((string) $turns, 'agent turns')];
    }

    private static function needOf(AgentSession $session): HomeNeedData
    {
        $resource = $session->asResource();
        $name = $session->agent->name;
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
