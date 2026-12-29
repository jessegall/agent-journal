<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Publishing\Contracts\SpentAgentSource;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * The agents whose work is over for good, or that left the lists.
 */
final readonly class SpentAgents implements SpentAgentSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function spentActorIds(): Builder
    {
        return Agent::query()->spent()->select('actor_id');
    }
}
