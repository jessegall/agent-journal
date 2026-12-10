<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Contracts;

use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\McpReadContinuation;

/**
 * @deprecated
 */
interface TextFieldPager
{
    /**
     * @param  array<string, string>  $text
     */
    public function start(McpReadContinuation $record, array $text): McpReadContinuation;

    /**
     * The position inside one named field, at a line and the character inside it, such as an excerpt search found.
     *
     * @param  array<string, string>  $text
     */
    public function startAt(
        McpReadContinuation $record,
        array $text,
        string $field,
        int $line,
        int $character,
    ): McpReadContinuation;

    /**
     * @param  array<string, mixed>  $summary
     * @param  array<string, string>  $text
     */
    public function page(array $summary, array $text, McpReadContinuation $position, string $selectorName): ToolResult;
}
