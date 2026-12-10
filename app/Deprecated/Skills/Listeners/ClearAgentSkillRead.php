<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Listeners;

use App\Agents\Events\ContextStarted;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Drivers\Hooks\Enums\ContextStartType;
use App\Deprecated\Resolvers\Agents\AgentResolver;

/**
 * A session that starts begins with no skill read on record for its agent; a clear or a compaction keeps the rows.
 *
 * @deprecated
 */
final readonly class ClearAgentSkillRead implements Listener
{
    private const int MOST_READS_AT_ONCE = 100;

    public function __construct(

        // ----------[ Resolvers ]----------

    ) {}

    public function handle(ContextStarted $event): void
    {
        if ($event->type !== ContextStartType::Start) {
            return;
        }

        // A session that starts afresh begins with no read on record.
        $agentId = $event->target->agentId;

        $agent = AgentResolver::one($agentId)->resolve();

        while (($entries = $agent->firstSkillReads(self::MOST_READS_AT_ONCE))->isNotEmpty()) {
            foreach ($entries as $entry) {
                $agent->deleteSkillReadEntry($entry->id);
            }
        }
    }
}
