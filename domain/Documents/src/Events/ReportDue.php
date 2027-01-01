<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use Domain\Core\Agents\Contracts\ReportDueEvent;

/**
 * A report that was handed in is to be read, anew when its text changed; one of no lines was deleted.
 */
final readonly class ReportDue implements ReportDueEvent
{
    /**
     * @param  string  $reportId
     * @param  string  $messageId  the message that names the report
     * @param  string  $inboxId
     * @param  string  $writerId
     * @param  list<string>  $readerActorIds
     * @param  int  $lineCount
     * @param  string  $howToRead
     */
    public function __construct(
        public string $reportId,
        public string $messageId,
        public string $inboxId,
        public string $writerId,
        public array $readerActorIds,
        public int $lineCount,
        public string $howToRead,
    ) {}
}
