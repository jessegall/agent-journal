<?php

declare(strict_types=1);

namespace Domain\Documents\Repositories\Support;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Exceptions\ToolArgumentInvalid;
use App\Mcp\Support\McpReadContinuation;
use App\Mcp\Support\Text\TextPreview;
use App\Mcp\Support\ToolArgumentSet;
use App\Support\Data\RecordIdentity;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Contracts\Documents\DocumentReader as DocumentReaderContract;
use Domain\Documents\Data\DocumentReadCard;
use Domain\Documents\Enums\PublicationView;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\DocumentRevisionReader;
use Domain\Documents\Support\Mcp\PublicationChunker;
use Domain\Documents\Support\Mcp\PublicationPageReader;
use Illuminate\Database\Eloquent\Collection;

final readonly class DocumentReader implements DocumentReaderContract
{
    public const string TOOL = 'documents_read';

    private const string KEY = 'doc_id';

    private const int REVISIONS = 8;

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private ContinuationCodecContract $continuations,
        private PublicationChunker $chunks,
        private PublicationPageReader $pages,

    ) {}

    public function document(int|string $id, ToolArgumentSet $arguments): ToolResult
    {
        $document = $this->document->published($id)->resolve();
        $current = DocumentRevisionReader::current($document);
        $cursor = $arguments->continuation();

        $position = $this->position($cursor, $id, $current, $arguments);

        if (! $this->hasExplicitRevision($position)) {
            $position->assertCurrentRevision($current->number);
        }

        $revision = $this->revision($position, $current, $document);

        return $this->presentRevision($document, $revision, $position, $arguments);
    }

    private function firstRead(string $selector, int $current, ToolArgumentSet $arguments): McpReadContinuation
    {
        $requestedRevision = $arguments->optionalWholeNumber('revision');

        if ($this->requestsInitialRevision($requestedRevision)) {
            throw ToolArgumentInvalid::for('revision', 'a positive revision number');
        }

        return new McpReadContinuation(
            self::TOOL,
            $selector,
            [
                'view' => $arguments->enumOr('view', PublicationView::Summary)->value,
                'explicit_revision' => $requestedRevision !== null,
            ],
            1,
            revision: $requestedRevision ?? $current,
        );
    }

    private function body(
        DocumentRevision $revision,
        McpReadContinuation $position,
        ToolArgumentSet $arguments,
        DocumentReadCard $card,
    ): ToolResult {
        $bodyPosition = $this->bodyPosition($arguments, $position, $revision);

        return $this->chunks->page($revision->body, $bodyPosition, self::KEY, $card->toArray());
    }

    private function summary(
        DocumentRevision $revision,
        McpReadContinuation $position,
        DocumentReadCard $card,
    ): ToolResult {
        $text = MarkdownText::body($revision->body);

        return $this->pages->summary($text, $revision->abstract, $position, self::KEY, $card);
    }

    private function revisions(Document $document, McpReadContinuation $position, DocumentReadCard $card): ToolResult
    {
        $matching = $document->revisions()->sharedPublished()->orderBy('number')
            ->where('number', '>=', $position->offset)->limit(self::REVISIONS + 1)->get();

        $page = $matching->take(self::REVISIONS);
        $last = $page->last();

        $next = $this->next($last, $matching, $page, $position);

        return ToolResult::succeeded([
            ...$card->toArray(),
            'revisions' => $page->map(fn (DocumentRevision $revision) => [
                'revision' => $revision->number,
                'title' => TextPreview::within($revision->title, 100),
                'author_type' => $revision->author_type,
                'author_id' => $revision->author_id,
            ])->all(),
        ], $next);
    }

    private function revision(
        McpReadContinuation $position,
        DocumentRevision $current,
        Document $document,
    ): DocumentRevision {
        if ($this->namesCurrentRevision($position, $current)) {
            return $current;
        }

        return DocumentRevisionReader::published($document, (string) $position->revision);
    }

    private function bodyPosition(
        ToolArgumentSet $arguments,
        McpReadContinuation $position,
        DocumentRevision $revision,
    ): McpReadContinuation {
        if ($arguments->continuation() !== null) {
            return $position;
        }

        return $this->chunks->range($position, MarkdownText::body($revision->body), $arguments);
    }

    /**
     * @param  Collection<int, DocumentRevision>  $matching
     * @param  Collection<int, DocumentRevision>  $page
     * @return array{}|array{NextAction}
     */
    private function next(
        DocumentRevision|null $last,
        Collection $matching,
        Collection $page,
        McpReadContinuation $position,
    ): array {
        if ($this->hasNoFurtherMatches($last, $matching, $page)) {
            return [];
        }

        return [$this->continuations->link(new McpReadContinuation(
            $position->tool,
            $position->selector,
            $position->filters,
            $last->number + 1,
            revision: $position->revision,
        ), self::KEY)];
    }

    private function position(
        string|null $cursor,
        int|string $id,
        DocumentRevision $current,
        ToolArgumentSet $arguments,
    ): McpReadContinuation {
        if ($cursor === null) {
            return $this->firstRead((string) $id, $current->number, $arguments);
        }

        return $this->continuations->open($cursor, self::TOOL, (string) $id);
    }

    private function presentRevision(
        Document $document,
        DocumentRevision $revision,
        McpReadContinuation $position,
        ToolArgumentSet $arguments,
    ): ToolResult {
        $view = PublicationView::from($position->filters['view']);
        $publication = $document->asResource();
        $version = $revision->asResource();
        $card = new DocumentReadCard($publication->number, $publication->id, $version->number);

        return match ($view) {
            PublicationView::Summary => $this->summary($revision, $position, $card),
            PublicationView::Body => $this->body($revision, $position, $arguments, $card),
            PublicationView::Revisions => $this->revisions($document, $position, $card),
            PublicationView::Comments => $this->pages->comments(
                new RecordIdentity(Document::linkType(), $publication->id),
                $position,
                self::KEY,
                $card,
            ),
        };
    }

    private function namesCurrentRevision(
        \App\Mcp\Support\McpReadContinuation $position,
        \Domain\Documents\Models\DocumentRevision $current,
    ): bool
    {
        return $position->revision === $current->number;
    }

    private function hasExplicitRevision(\App\Mcp\Support\McpReadContinuation $position): bool
    {
        return (bool) ($position->filters['explicit_revision']);
    }

    private function requestsInitialRevision(int|null $requestedRevision = null): bool
    {
        return $requestedRevision === 0;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<*, *>  $matching
     * @param  \Illuminate\Database\Eloquent\Collection<*, *>  $page
     * @phpstan-assert-if-false !=null $last
     */
    private function hasNoFurtherMatches(
        \Domain\Documents\Models\DocumentRevision|null $last,
        \Illuminate\Database\Eloquent\Collection $matching,
        \Illuminate\Database\Eloquent\Collection $page,
    ): bool
    {
        return $last === null || $matching->count() <= $page->count();
    }
}
