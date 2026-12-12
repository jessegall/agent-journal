<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Finds the agent records whose name holds the words.
 */
final readonly class AgentSearch implements SearchProvider
{
    #[Override]
    public function search(string $words, int $limit): array
    {
        return Agent::query()->containingWords($words)->limit($limit)->get()->map(self::hitOf(...))->values()->all();
    }

    /**
     * Makes a search hit of an agent, with its number and name.
     */
    private static function hitOf(Agent $agent): SearchHit
    {
        return SearchHit::of($agent, 'agents.show', "#{$agent->number} {$agent->name}");
    }
}
