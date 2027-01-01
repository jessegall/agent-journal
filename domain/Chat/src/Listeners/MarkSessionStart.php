<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Sessions\Contracts\PreparedStartRegistry;
use App\Engine\Sessions\Dto\PreparedStart;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Support\SessionMarkWriter;
use Domain\Chat\Support\ToolMarkReader;

/**
 * Marks each allowed session start in the chat of its run, with the exact reply it was sent.
 */
#[DisplayOnly]
final readonly class MarkSessionStart
{
    public function __construct(
        private PreparedStartRegistry $starts,
        private SessionMarkWriter $marks,
    ) {}

    /**
     * Writes the start, even for an empty reply. A start that follows a compaction is no start for the reader.
     */
    public function handle(SessionReplyPrepared $prepared): void
    {
        $starts = $this->starts->get($prepared->origin, $prepared->hookId)->filter(self::isNewStart(...));

        foreach ($starts as $start) {
            $this->marks->write($start, self::class, ToolMarkReader::START, new MarkContent($start->snapshot()));
        }
    }

    /**
     * Whether the session start begins a new session, rather than going on after a compaction.
     */
    private static function isNewStart(PreparedStart $start): bool
    {
        return ! $start->isAfterCompaction;
    }
}
