<?php

declare(strict_types=1);

namespace App\Agents\Values;

/**
 * One MCP tool call as it ended: the tool, the arguments the agent sent and the answer it got, each as JSON text, its
 * outcome (ok or the refusal's code) and how long it took.
 */
final readonly class RecordedToolCall
{
    public function __construct(
        public string $tool,
        public string $arguments,
        public string $answer,
        public string $outcome,
        public int $milliseconds,
    ) {}
}
