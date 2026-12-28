<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\HandInReport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\CurrentRun;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\AnsweredMessageReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Models\Document;

#[Handles(HandInReportCommand::class)]
final readonly class HandInReportHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $run,
        private InboxesApi $inboxes,
        private AnsweredMessageReader $answered,
    ) {}

    /**
     * Creates the report and names it in one line in the chat its writer works for, as the answer on the work it was
     * given there.
     */
    public function handle(Actor $actor, HandInReportData $data): Document
    {
        $report = Document::create($actor, DocumentType::Report, $data->document());

        foreach ($this->run->origin() as $origin) {
            foreach (InboxSubject::inboxIdOf($origin->subject) as $inboxId) {
                $answeredId = $this->answered->answeredBy($inboxId, $actor->actorId());

                $this->inboxes->send($inboxId, self::lineOf($report, $data), $answeredId);
            }
        }

        return $report;
    }

    /**
     * The one line that names the report and how it is read.
     */
    private static function lineOf(Document $report, HandInReportData $data): string
    {
        return __('documents.report_line', [
            'title' => $data->title,
            'summary' => $data->abstract,
            'report' => $report->id,
        ]);
    }
}
