<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Deprecated\Mcp\Contracts\TextFieldPager as TextFieldPagerContract;
use App\Deprecated\Mcp\Data\NextAction;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Exceptions\ContinuationStale;
use App\Deprecated\Mcp\Support\ContinuationCodec;
use App\Deprecated\Mcp\Support\McpReadContinuation;
use App\Deprecated\Mcp\Support\TextChunk;

/**
 * Pages named fields of a record's text without splitting a Unicode character.
 *
 * @deprecated
 */
final readonly class TextFieldPager implements TextFieldPagerContract
{
    private const int CHUNK_BYTES = 900;

    public function __construct(private ContinuationCodec $continuations) {}

    /**
     * @param  array<string, string>  $text
     */
    public function start(McpReadContinuation $record, array $text): McpReadContinuation
    {
        return new McpReadContinuation(
            $record->tool,
            $record->selector,
            [...$record->filters, 'field' => 0, 'text_digest' => $this->digest($text)],
            1,
            revision: $record->revision,
        );
    }

    /**
     * @param  array<string, string>  $text
     */
    public function startAt(
        McpReadContinuation $record,
        array $text,
        string $field,
        int $line,
        int $character,
    ): McpReadContinuation {
        $fields = array_keys($text);
        $index = array_search($field, $fields, true);

        return new McpReadContinuation(
            $record->tool,
            $record->selector,
            [...$record->filters, 'field' => $index === false ? 0 : $index, 'text_digest' => $this->digest($text)],
            $line,
            $character,
            revision: $record->revision,
        );
    }

    /**
     * @param  array<string, mixed>  $summary
     * @param  array<string, string>  $text
     */
    public function page(array $summary, array $text, McpReadContinuation $position, string $selectorName): ToolResult
    {
        if ($this->hasChangedText($position, $text)) {
            throw ContinuationStale::textChanged();
        }

        $field = (int) $position->filters['field'];
        $name = array_keys($text)[$field];
        $chunk = TextChunk::of($text[$name], $position->offset, $position->characterOffset, self::CHUNK_BYTES);

        $nextActions = $this->next($position, $chunk, $field, count($text), $selectorName);

        return ToolResult::succeeded([
            ...$summary,
            $name => $chunk->text,
            'text_field' => $name,
            'line_start' => $chunk->lineStart,
            'character_offset' => $chunk->characterStart,
        ], $nextActions);
    }

    /**
     * @param  array<string, string>  $text
     */
    private function digest(array $text): string
    {
        return hash('sha256', json_encode($text, JSON_THROW_ON_ERROR));
    }

    /**
     * @return list<NextAction>
     */
    private function next(
        McpReadContinuation $position,
        TextChunk $chunk,
        int $field,
        int $total,
        string $selectorName,
    ): array {
        if ($this->hasReachedLastChunk($chunk, $field, $total)) {
            return [];
        }

        return [$this->continuations->link(
            new McpReadContinuation(
                $position->tool,
                $position->selector,
                [...$position->filters, 'field' => $chunk->hasMore ? $field : $field + 1],
                $chunk->hasMore ? $chunk->nextLine : 1,
                $chunk->hasMore ? $chunk->nextCharacter : 0,
                $position->revision,
            ),
            $selectorName,
        )];
    }

    /** @param  array<array-key, mixed>  $text */
    private function hasChangedText(McpReadContinuation $position, array $text): bool
    {
        return $position->filters['text_digest'] !== $this->digest($text);
    }

    private function hasReachedLastChunk(TextChunk $chunk, int $field, int $total): bool
    {
        return ! $chunk->hasMore && $field + 1 >= $total;
    }
}
