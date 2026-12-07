<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Mcp;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Exceptions\ToolArgumentInvalid;
use App\Mcp\Support\McpReadContinuation;
use App\Mcp\Support\Text\TextPreview;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Contracts\Reports\ReportRepository;
use Domain\Documents\Data\DocumentListSelection;
use Domain\Documents\Data\PublicationCard;
use Domain\Documents\Enums\AttentionFilter;

final readonly class PublicationListReader
{
    /**
     * The selector a publication list's continuation is issued and opened under.
     */
    private const string SELECTOR = 'publications';

    public function __construct(
        private DocumentRepository $documents,
        private ReportRepository $reports,
        private ContinuationCodecContract $continuations,
    ) {}

    public function documents(ToolArgumentSet $arguments): ToolResult
    {
        $position = $this->position('documents_list', $arguments);
        $page = $this->documents->list($this->filters($position, AttentionFilter::All));

        return $this->page($page->records, $page->hasNextPage, $position);
    }

    public function reports(ToolArgumentSet $arguments): ToolResult
    {
        $position = $this->position('reports_list', $arguments, $arguments->enumOr('state', AttentionFilter::Active));
        $state = AttentionFilter::from($position->filters['state']);
        $page = $this->reports->list($this->filters($position, $state));

        return $this->page($page->records, $page->hasNextPage, $position);
    }

    private function filters(McpReadContinuation $position, AttentionFilter $attention): DocumentListSelection
    {
        return DocumentListSelection::from([
            'attention' => $attention,
            'query' => $position->filters['search'],
            'page' => $position->offset,
            'perPage' => 8,
        ]);
    }

    private function position(
        string $tool,
        ToolArgumentSet $arguments,
        AttentionFilter|null $state = null,
    ): McpReadContinuation {
        $cursor = $arguments->continuation();

        if ($cursor !== null) {
            return $this->continuations->open($cursor, $tool, self::SELECTOR);
        }

        $search = $arguments->optionalString('search');

        if ($this->exceedsSearchLength($search)) {
            throw ToolArgumentInvalid::for('search', 'at most 200 characters');
        }

        $filters = [
            'search' => $search,
            'state' => $state?->value,
        ];

        $offset = $arguments->positiveIntegerOr('page', 1, 1_000_000);

        return new McpReadContinuation($tool, self::SELECTOR, $filters, $offset);
    }

    /**
     * @param  list<PublicationCard>  $cards
     */
    private function page(array $cards, bool $hasNext, McpReadContinuation $position): ToolResult
    {
        $entries = array_map(fn (PublicationCard $card) => [
            'id' => (int) $card->number,
            'record_id' => $card->id,
            'title' => TextPreview::within($card->title, 100),
            'abstract' => TextPreview::within($card->abstract, 120),
        ], $cards);

        $next = $this->next($hasNext, $position);

        return ToolResult::succeeded(['cards' => $entries, 'page' => $position->offset], $next);
    }

    /**
     * @return array{}|array{NextAction}
     */
    private function next(bool $hasNext, McpReadContinuation $position): array
    {
        if (! $hasNext) {
            return [];
        }

        return [new NextAction($position->tool, [
            'continuation' => $this->continuations->issue(new McpReadContinuation(
                $position->tool,
                self::SELECTOR,
                $position->filters,
                $position->offset + 1,
            )),
        ])];
    }

    /** @phpstan-assert-if-true !=null $search */
    private function exceedsSearchLength(string|null $search = null): bool
    {
        return $search !== null && mb_strlen($search) > 200;
    }
}
