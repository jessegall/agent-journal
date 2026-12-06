<?php

declare(strict_types=1);

namespace Domain\Documents\Repositories\Support;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Exceptions\ToolArgumentInvalid;
use App\Mcp\Support\McpReadContinuation;
use App\Mcp\Support\ToolArgumentSet;
use App\Support\Data\RecordIdentity;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Contracts\Reports\ReportReader as ReportReaderContract;
use Domain\Documents\Data\ReportReadCard;
use Domain\Documents\Enums\PublicationView;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;
use Domain\Documents\Support\Mcp\PublicationChunker;
use Domain\Documents\Support\Mcp\PublicationPageReader;

final readonly class ReportReader implements ReportReaderContract
{
    public const string TOOL = 'reports_read';

    private const string KEY = 'report_id';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ReportResolver $report,

        // ----------[ Dependencies ]----------

        private ContinuationCodecContract $continuations,
        private PublicationChunker $chunks,
        private PublicationPageReader $pages,

    ) {}

    public function report(int|string $id, ToolArgumentSet $arguments): ToolResult
    {
        $report = $this->report->published($id)->resolve();
        $cursor = $arguments->continuation();

        $position = $this->position($cursor, $id, $arguments);

        $card = new ReportReadCard($report->number, $report->id, $report->attention);

        $body = MarkdownText::body($report->body);

        return match (PublicationView::from($position->filters['view'])) {
            PublicationView::Summary => $this->pages->summary(
                $body,
                $report->abstract,
                $position,
                self::KEY,
                $card,
            ),
            PublicationView::Body => $this->bodyPage($report, $body, $cursor, $position, $arguments, $card),
            PublicationView::Comments => $this->pages->comments(
                new RecordIdentity(Report::linkType(), $report->id),
                $position,
                self::KEY,
                $card,
            ),
            PublicationView::Revisions => throw ToolArgumentInvalid::for('view', 'summary, body, or comments'),
        };
    }

    /**
     * The report's body a chunk at a time: a first read starts the range, a continuation goes on where it stopped.
     */
    private function bodyPage(
        Report $report,
        MarkdownText $body,
        string|null $cursor,
        McpReadContinuation $position,
        ToolArgumentSet $arguments,
        ReportReadCard $card,
    ): ToolResult {
        $range = $this->range($cursor, $position, $body, $arguments);

        return $this->chunks->page($report->body, $range, self::KEY, $card->toArray());
    }

    private function range(
        string|null $cursor,
        McpReadContinuation $position,
        MarkdownText $body,
        ToolArgumentSet $arguments,
    ): McpReadContinuation {
        if ($cursor !== null) {
            return $position;
        }

        return $this->chunks->range($position, $body, $arguments);
    }

    private function position(string|null $cursor, int|string $id, ToolArgumentSet $arguments): McpReadContinuation
    {
        if ($cursor === null) {
            return new McpReadContinuation(
                self::TOOL,
                (string) $id,
                ['view' => $arguments->enumOr('view', PublicationView::Summary)->value],
                1,
                revision: 1,
            );
        }

        return $this->continuations->open($cursor, self::TOOL, (string) $id);
    }
}
