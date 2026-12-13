<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * The agents a script can run for: every actor that is an agent.
 */
final readonly class AgentRecipient implements ScriptRecipient
{
    #[Override]
    public static function key(): string
    {
        return 'Agent';
    }

    #[Override]
    public function includes(Actor $actor): bool
    {
        return Agent::query()->ofActorIds([$actor->getKey()])->exists();
    }
}
