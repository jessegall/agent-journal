<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Sessions\Contracts\PreparedStartRegistry;
use App\Engine\Sessions\Dto\PreparedStart;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use Domain\Chat\Support\CompactionLine;

/**
 * Marks a compaction before an allowed session start in the chat of its run, as a line of its own.
 */
#[DisplayOnly]
final readonly class MarkSessionCompaction
{
    public function __construct(
        private PreparedStartRegistry $starts,
        private CompactionLine $line,
    ) {}

    /**
     * Shows the compaction as done when the start follows one.
     */
    public function handle(SessionReplyPrepared $prepared): void
    {
        $starts = $this->starts->get($prepared->origin, $prepared->hookId)->filter(self::followsCompaction(...));

        foreach ($starts as $start) {
            $this->line->finish($start->origin);
        }
    }

    /**
     * Whether the start follows a compaction.
     */
    private static function followsCompaction(PreparedStart $start): bool
    {
        return $start->isAfterCompaction;
    }
}
