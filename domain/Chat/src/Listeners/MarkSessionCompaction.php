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
 * Marks a compaction before an allowed session start in the chat of its run, as a line of its own.
 */
#[DisplayOnly]
final readonly class MarkSessionCompaction
{
    public function __construct(
        private PreparedStartRegistry $starts,
        private SessionMarkWriter $marks,
    ) {}

    /**
     * Writes the compaction line when the start follows one.
     */
    public function handle(SessionReplyPrepared $prepared): void
    {
        $starts = $this->starts->get($prepared->origin, $prepared->hookId)->filter(self::followsCompaction(...));

        foreach ($starts as $start) {
            $this->marks->write($start, self::class, ToolMarkReader::COMPACT, new MarkContent());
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
