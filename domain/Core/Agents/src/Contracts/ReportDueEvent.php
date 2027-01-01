<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A report a message names is to be read, anew when its text changed; one of no lines is to be read no more.
 */
interface ReportDueEvent extends BusMessage
{
    /**
     * The id of the report.
     */
    public string $reportId { get; }

    /**
     * The message that names the report.
     */
    public string $messageId { get; }

    /**
     * The inbox of that message.
     */
    public string $inboxId { get; }

    /**
     * The actor who wrote the report.
     */
    public string $writerId { get; }

    /**
     * The actors of that inbox who have not written these words of the report.
     *
     * @var list<string>
     */
    public array $readerActorIds { get; }

    /**
     * How many lines the report has.
     */
    public int $lineCount { get; }

    /**
     * The sentence that says which tool reads the report.
     */
    public string $howToRead { get; }
}
