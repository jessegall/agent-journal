<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Contracts;

use App\Deprecated\Mcp\Data\ToolResult;
use Closure;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;

/**
 * One MCP call of the signed agent: it runs a tool's or resource's answer and turns a failure into a refusal.
 *
 * @deprecated
 */
interface McpCall
{
    /**
     * @param  array<string, mixed>  $arguments  what the agent sent, kept in its tool call log
     * @param  Closure(): ToolResult  $toolReply
     */
    public function replyTool(string $tool, array $arguments, Closure $toolReply): ResponseFactory;

    /**
     * @param  Closure(): Response  $content
     */
    public function replyResource(string $uri, Closure $content): Response;
}
