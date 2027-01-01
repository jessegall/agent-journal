<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Fixtures;

use Domain\Core\Agents\Contracts\ReportDueEvent;

/**
 * A report of ten lines that a message names, as a domain that keeps reports says it.
 */
final readonly class ReportDue implements ReportDueEvent
{
    public string $reportId;

    public int $lineCount;

    public string $howToRead;

    /**
     * @param  string  $messageId
     * @param  string  $inboxId
     * @param  string  $writerId
     * @param  list<string>  $readerActorIds
     */
    public function __construct(
        public string $messageId,
        public string $inboxId,
        public string $writerId,
        public array $readerActorIds,
    ) {
        $this->reportId = 'report';
        $this->lineCount = 10;
        $this->howToRead = 'Read the report.';
    }
}
