<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\HandInReport;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use App\Engine\Sessions\CurrentRun;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\AnsweredMessageReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Jobs\DockNewDocument;
use Domain\Documents\Models\Document;
use Domain\Documents\Support\ReportAnnouncer;
use Generator;

#[Handles(HandInReportCommand::class)]
final readonly class HandInReportHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $run,
        private InboxesApi $inboxes,
        private AnsweredMessageReader $answered,
        private ReportAnnouncer $announcer,
    ) {}

    /**
     * Creates what is handed in and names it in one line in the chat its writer works for, as the answer on the work
     * it was given there. A document of its own gets its card in the chat of the user.
     */
    public function handle(Actor $actor, HandInReportData $data): Generator
    {
        $report = Document::create($actor, $data->type, $data->document());

        foreach ($this->run->origin() as $origin) {
            foreach (InboxSubject::inboxIdOf($origin->subject) as $inboxId) {
                $answeredId = $this->answered->answeredBy($inboxId, $actor->actorId());

                $line = $this->inboxes->send($inboxId, self::lineOf($report, $data), $answeredId);

                $report->nameInMessage($line);

                yield from $this->announcer->dueOf(
                    $report->asResource(),
                    $report->lineCount(),
                    new Some($actor->actorId()),
                );
            }
        }

        if ($data->type->is(DocumentType::Document)) {
            yield new DockNewDocument($report->id);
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
