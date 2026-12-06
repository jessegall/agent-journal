<?php

declare(strict_types=1);

namespace Domain\Memory\Support\Mcp;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Contracts\TextFieldPager as TextFieldPagerContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\McpReadContinuation;
use Domain\Memory\Contracts\MemoryRepository;

final readonly class MemoryReadResult
{
    public const string TOOL = 'memories_read';

    public function __construct(
        private MemoryRepository $memories,
        private ContinuationCodecContract $continuations,
        private TextFieldPagerContract $fields,
    ) {}

    public function read(string $id, string|null $cursor): ToolResult
    {
        $memory = $this->memories->memory($id);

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

        if (strlen(json_encode($text, JSON_THROW_ON_ERROR)) <= 3000) {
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
}
