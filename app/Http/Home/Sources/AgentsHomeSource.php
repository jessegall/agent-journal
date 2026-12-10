<?php

declare(strict_types=1);

namespace App\Http\Home\Sources;

use App\Http\Pages\Home\Contracts\HomeSource;
use App\Http\Pages\Home\Data\HomeFigureData;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Http\Resolvers\Agents\FailedSessionsResolver;
use App\Http\Resolvers\Agents\TurnCountResolver;
use Carbon\CarbonImmutable;

/**
 * Home's view of the agents: one whose last turn failed needs the owner, and the week counts the turns they ran.
 *
 * @deprecated
 */
final readonly class AgentsHomeSource implements HomeSource
{
    private const int FAILED_SHOWN_LIMIT = 3;

    public function needs(): array
    {
        $failed = FailedSessionsResolver::newest(self::FAILED_SHOWN_LIMIT)->resolve();
        $needs = [];

        foreach ($failed as $session) {
            $needs[] = HomeNeedData::needOf($session);
        }

        return $needs;
    }

    public function figures(): array
    {
        $weekStart = CarbonImmutable::now()->startOfWeek();
        $turns = TurnCountResolver::since($weekStart)->resolve();

        return [new HomeFigureData((string) $turns, 'agent turns')];
    }
}
