<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

/**
 * What one MCP call answered: the response sent back, its outcome (ok or the refusal's code) and how long it took.
 *
 * @template T
 *
 * @deprecated
 */
final readonly class McpReply
{
    /**
     * @param  T  $response
     */
    public function __construct(
        public mixed $response,
        public string $outcome,
        public int $milliseconds,
    ) {}
}
