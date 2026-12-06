<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Scopes;

use App\Agents\Models\AgentSession;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Skills\Models\SkillGeneration;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * The skill generation a session was handed at its start; none when it was handed none.
 *
 * @implements RecordScope<SkillGeneration>
 */
final readonly class HandedSessionGenerationScope implements RecordScope
{
    /**
     * @param  AgentSessionResolver<AgentSession> & RecordResolver<AgentSession>  $sessionResolver  read when the scope is
     *                                                                                              applied
     */
    public function __construct(private AgentSessionResolver&RecordResolver $sessionResolver) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof SkillGeneration;
    }

    /**
     * @param  JournalBuilder<SkillGeneration>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $handedIds = array_filter([$this->sessionResolver->resolve()->skill_generation_id]);

        $query->whereKey($handedIds);
    }
}
