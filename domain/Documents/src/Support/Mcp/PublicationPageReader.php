<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Mcp;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\McpReadContinuation;
use App\Mcp\Support\Text\TextPreview;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use App\Support\MarkdownText;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\CommentDetail;
use Domain\Documents\Data\DocumentReadCard;
use Domain\Documents\Data\ReportReadCard;

final readonly class PublicationPageReader
{
    private const int OUTLINE_ENTRIES = 20;

    public function __construct(
        private CommentRepository $comments,
        private ContinuationCodecContract $continuations,
        private PublicationChunker $chunks,
    ) {}

    public function summary(
        MarkdownText $body,
        string $abstract,
        McpReadContinuation $position,
        string $key,
        DocumentReadCard|ReportReadCard $card,
    ): ToolResult {
        $outline = $body->outline();
        $entries = $this->outlineEntries($abstract, $outline, $position);

        $next = $position->offset + count($entries);

        $actions = $this->actions($next, $outline, $position, $key);

        return ToolResult::succeeded([...$card->toArray(), 'abstract' => $abstract, 'outline' => $entries], $actions);
    }

    public function comments(
        RecordIdentity $record,
        McpReadContinuation $position,
        string $key,
        DocumentReadCard|ReportReadCard $card,
    ): ToolResult {
        $page = $this->comments->list($record, new IdListPage($position->filters['after_comment'] ?? null, 1));
        $entry = $page->comments[0] ?? null;

        if ($entry === null) {
            return ToolResult::succeeded([...$card->toArray(), 'comments' => []]);
        }

        return $this->commentPage($entry->comment, $page->nextAfter, $position, $key, $card);
    }

    /**
     * @param  list<string>  $outline
     * @return array{}|array{NextAction}
     */
    private function actions(int $next, array $outline, McpReadContinuation $position, string $key): array
    {
        if ($next > count($outline)) {
            return [];
        }

        return [$this->continuations->link(new McpReadContinuation(
            $position->tool,
            $position->selector,
            $position->filters,
            $next,
            revision: $position->revision,
        ), $key)];
    }

    private function commentPage(
        CommentDetail $comment,
        string|null $nextAfter,
        McpReadContinuation $position,
        string $key,
        DocumentReadCard|ReportReadCard $card,
    ): ToolResult {
        $commentPage = $this->chunks->page($comment->body, $position, $key, [
            ...$card->toArray(),
            'comment' => [
                'id' => $comment->id,
                'author_type' => $comment->authorType,
                'author_id' => $comment->authorId,
                'created_at' => $comment->createdAt,
            ],
        ]);

        if ($commentPage->nextActions !== [] || $nextAfter === null) {
            return $commentPage;
        }

        return ToolResult::succeeded($commentPage->responseFields, [$this->continuations->link(new McpReadContinuation(
            $position->tool,
            $position->selector,
            [...$position->filters, 'after_comment' => $nextAfter],
            1,
            revision: $position->revision,
        ), $key)]);
    }

    /**
     * @param  list<string>  $outline
     * @return list<string>
     */
    private function outlineEntries(string $abstract, array $outline, McpReadContinuation $position): array
    {
        $entries = [];
        $length = strlen(json_encode($abstract, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        foreach (array_slice($outline, $position->offset - 1, self::OUTLINE_ENTRIES) as $heading) {
            $excerpt = TextPreview::within($heading, 70);
            $length += strlen(json_encode($excerpt, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) + 1;

            if ($entries !== [] && $length > 6200) {
                break;
            }

            $entries[] = $excerpt;
        }

        return $entries;
    }
}
