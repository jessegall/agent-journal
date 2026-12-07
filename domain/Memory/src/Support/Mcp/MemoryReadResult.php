<?php

declare(strict_types=1);

namespace Domain\Memory\Support\Mcp;

use App\Actors\Contracts\CurrentActor;
use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Contracts\TextFieldPager as TextFieldPagerContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\McpReadContinuation;
use Domain\Memory\Dtos\MemoryCard;
use Domain\Memory\Dtos\Support\MemoryCardSelection;

final readonly class MemoryReadResult
{
    public const string TOOL = 'memories_read';

    public function __construct(
        private CurrentActor $actors,
        private ContinuationCodecContract $continuations,
        private TextFieldPagerContract $fields,
    ) {}

    public function read(string $id, string|null $cursor = null): ToolResult
    {
        $selection = new MemoryCardSelection($this->actors->actor(), $id);
        $memory = MemoryCardResolver::of($selection)->resolve();

        return $this->pageFor($memory, $cursor, $id);
    }

    private function pageFor(MemoryCard $memory, string|null $cursor, string $id): ToolResult
    {
        $summary = [
            'memory_id' => $memory->id,
            'number' => $memory->number,
            'weight' => $memory->weight,
            'revision' => $memory->revision,
        ];

        $text = ['text' => $memory->text];

        if ($cursor !== null) {
            $position = $this->continuations->open($cursor, self::TOOL, $id);
            $position->assertCurrentRevision($memory->revision);

            return $this->fields->page($summary, $text, $position, 'memory_id');
        }

        if (self::fitsSingleReply($text)) {
            return ToolResult::succeeded([...$summary, ...$text]);
        }

        $position = $this->fields->start(new McpReadContinuation(
            self::TOOL,
            $id,
            [],
            1,
            revision: $memory->revision,
        ), $text);

        return $this->fields->page($summary, $text, $position, 'memory_id');
    }

    /** @param array{text: string} $text */
    private static function fitsSingleReply(array $text): bool
    {
        return strlen(json_encode($text, JSON_THROW_ON_ERROR)) <= 3000;
    }
}
