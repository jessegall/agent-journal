<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Documents\Events\ReportDue;
use Domain\Documents\Resources\DocumentResource;
use Generator;

/**
 * Makes the event that says a handed-in report is to be read.
 */
final readonly class ReportAnnouncer
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The event for the message that names the report; none for a document no message names.
     *
     * @param  DocumentResource  $report
     * @param  int  $lineCount  none for a report that is deleted
     * @param  Option<string>  $editorId  who wrote the words, who has nothing to read; none for the report's writer
     * @return Generator<mixed, ReportDue>
     */
    public function dueOf(DocumentResource $report, int $lineCount, Option $editorId = new None()): Generator
    {
        $editor = $editorId->getOrElse($report->actorId);

        foreach ($report->reportMessageId as $messageId) {
            foreach ($this->inboxes->findMessageById($messageId) as $message) {
                $filters = InboxFilters::all()->withMembers()->only($message->inboxId);

                foreach ($this->inboxes->findMany($filters) as $inbox) {
                    yield new ReportDue(
                        reportId: $report->id,
                        messageId: $messageId,
                        inboxId: $message->inboxId,
                        writerId: $report->actorId,
                        readerActorIds: array_values(array_diff($inbox->memberActorIds(), [$editor])),
                        lineCount: $lineCount,
                        howToRead: __('documents.read_report', ['report' => $report->id]),
                    );
                }
            }
        }
    }
}
