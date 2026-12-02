<?php

declare(strict_types=1);

namespace App\Support\Listeners;

use App\Agents\Events\ContextStarted;
use App\Bus\Contracts\Events\Listener;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\Skills\Models\SkillReadEntry;

/**
 * A session that starts begins with no skill read on record for its agent; a clear or a compaction keeps the rows.
 */
final readonly class ClearAgentSkillReads implements Listener
{
    public function handle(ContextStarted $event): void
    {
        if ($event->type !== ContextStartType::Start) {
            return;
        }

        // A session that starts afresh begins with no read on record.
        while (($entries = SkillReadEntry::findBatchOfAgent($event->target->agentId))->isNotEmpty()) {
            foreach ($entries as $entry) {
                $entry->forget();
            }
        }
    }
}
