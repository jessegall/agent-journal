<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Agents\Models\AgentSession;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\RecordScope;
use Illuminate\Database\Eloquent\Model;

/**
 * The session an agent runs now, newest first.
 *
 * @implements RecordScope<AgentSession>
 */
final readonly class LiveSessionScope implements RecordScope
{
    public function __construct(private string $agentId) {}

    public function accepts(Model $model): bool
    {
        return $model instanceof AgentSession;
    }

    /**
     * @param  JournalBuilder<AgentSession>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $query->runningFor($this->agentId)->newestFirst();
    }
}
