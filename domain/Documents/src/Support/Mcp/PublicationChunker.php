<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Mcp;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Exceptions\ToolArgumentInvalid;
use App\Mcp\Support\McpReadContinuation;
use App\Mcp\Support\TextChunk;
use App\Mcp\Support\ToolArgumentSet;
use App\Support\MarkdownText;

final readonly class PublicationChunker
{
    private const int ESCAPED_CHUNK_BYTES = 900;

    public function __construct(private ContinuationCodecContract $continuations) {}

    public function range(
        McpReadContinuation $position,
        MarkdownText $body,
        ToolArgumentSet $arguments,
    ): McpReadContinuation {
        $section = $arguments->optionalString('section');
        $firstLine = $arguments->optionalWholeNumber('line_start');
        $lastLine = $arguments->optionalWholeNumber('line_end');
        $offset = $arguments->optionalWholeNumber('character_offset');

        $this->assertRangeAvailable($section, $firstLine, $lastLine, $offset);

        if ($section !== null) {
            return $this->sectionRange($position, $body, $section);
        }

        return $this->lineRange($position, $arguments, $offset !== null ? $firstLine : $lastLine);
    }

    private function lineRange(McpReadContinuation $position, ToolArgumentSet $arguments, int|null $lastLine = null): McpReadContinuation
    {
        $firstLine = $arguments->wholeNumberOr('line_start', 1);
        $offset = $arguments->wholeNumberOr('character_offset', 0);

        return $position->lines($firstLine, $lastLine, $offset);
    }

    /**
     * @param  array<string, mixed>  $card
     */
    public function page(string $text, McpReadContinuation $position, string $selectorName, array $card): ToolResult
    {
        $chunk = $this->chunk($text, $position);

        $next = $this->next($chunk, $position, $selectorName);

        return ToolResult::succeeded([
            ...$card,
            'body' => $chunk->text,
            'line_start' => $chunk->lineStart,
            'line_end' => $chunk->nextCharacter > 0 ? $chunk->nextLine : $chunk->nextLine - 1,
            'character_offset' => $chunk->characterStart,
            'ends_line' => $chunk->nextCharacter === 0,
        ], $next);
    }

    private function chunk(string $text, McpReadContinuation $position): TextChunk
    {
        $lines = explode("\n", $text);
        $lastLine = $position->filters['line_end'] ?? count($lines);

        if ($position->offset < 1 || $lastLine < $position->offset || ! isset($lines[$position->offset - 1])) {
            throw ToolArgumentInvalid::for('line_start', 'a line in the record and within the selected range');
        }

        if ($position->characterOffset > mb_strlen($lines[$position->offset - 1])) {
            throw ToolArgumentInvalid::for('character_offset', 'a character offset within the selected line');
        }

        $selected = $this->selected($lastLine, $lines, $text);
        $chunk = TextChunk::of($selected, $position->offset, $position->characterOffset);

        if (strlen(json_encode($chunk->text, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) <= 5000) {
            return $chunk;
        }

        return TextChunk::of($selected, $position->offset, $position->characterOffset, self::ESCAPED_CHUNK_BYTES);
    }

    /**
     * @return array{}|array{NextAction}
     */
    private function next(TextChunk $chunk, McpReadContinuation $position, string $selectorName): array
    {
        if (! $chunk->hasMore) {
            return [];
        }

        return [$this->continuations->link(new McpReadContinuation(
            $position->tool,
            $position->selector,
            $position->filters,
            $chunk->nextLine,
            $chunk->nextCharacter,
            $position->revision,
        ), $selectorName)];
    }

    /**
     * @param  non-empty-list<string>  $lines
     */
    private function selected(mixed $lastLine, array $lines, string $text): string
    {
        if ($lastLine >= count($lines)) {
            return $text;
        }

        return implode("\n", array_slice($lines, 0, $lastLine));
    }

    private function assertRangeAvailable(string|null $section = null, int|null $firstLine = null, int|null $lastLine = null, int|null $offset = null): void
    {
        if ($section !== null && ($firstLine !== null || $lastLine !== null || $offset !== null)) {
            throw ToolArgumentInvalid::for('section', 'a section without line or character arguments');
        }

        if ($offset !== null && ($firstLine === null || ($lastLine !== null && $lastLine !== $firstLine))) {
            throw ToolArgumentInvalid::for('character_offset', 'a character offset on one explicitly selected line');
        }
    }

    private function sectionRange(McpReadContinuation $position, MarkdownText $body, string $section): McpReadContinuation
    {
        $selected = $body->sectionBy($section);

        return $position->lines($selected->firstLine, $selected->lastLine, 0);
    }
}
