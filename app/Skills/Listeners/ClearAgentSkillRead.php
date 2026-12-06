<?php

declare(strict_types=1);

namespace App\Skills\Listeners;

use App\Agents\Events\ContextStarted;
use App\Bus\Contracts\Events\Listener;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\Resolvers\Skills\SkillReadEntryResolver;
use App\Skills\Models\SkillReadEntry;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Support\Collection;

/**
 * A session that starts begins with no skill read on record for its agent; a clear or a compaction keeps the rows.
 */
final readonly class ClearAgentSkillRead implements Listener
{
    private const int MOST_READS_AT_ONCE = 100;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SkillReadEntryResolver $entry,

    ) {}

    public function handle(ContextStarted $event): void
    {
        if ($event->type !== ContextStartType::Start) {
            return;
        }

        // A session that starts afresh begins with no read on record.
        $agentId = $event->target->agentId;

        while (($entries = $this->firstReadsOf($agentId))->isNotEmpty()) {
            foreach ($entries as $entry) {
                $entry->forget();
            }
        }
    }

    /**
     * The agent's next batch of recorded skill reads.
     *
     * @return Collection<int, SkillReadEntry>
     */
    private function firstReadsOf(string $agentId): Collection
    {
        return $this->entry->withScope(fn (JournalBuilder $query) => $this->entriesOf($query, $agentId))
            ->many()
            ->resolve();
    }

    /**
     * @param  JournalBuilder<SkillReadEntry>  $query
     */
    private function entriesOf(JournalBuilder $query, string $agentId): void
    {
        $query->ofAgent($agentId)->limit(self::MOST_READS_AT_ONCE);
    }
}
