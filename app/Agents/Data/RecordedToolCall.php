<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Spatie\LaravelData\Dto;

/**
 * One MCP tool call as it ended: the tool, the arguments the agent sent and the answer it got, each as JSON text, its
 * outcome (ok or the refusal's code) and how long it took.
 */
final class RecordedToolCall extends Dto
{
    public function __construct(
        public readonly string $tool,
        public readonly string $arguments,
        public readonly string $answer,
        public readonly string $outcome,
        public readonly int $milliseconds,
    ) {}
}
