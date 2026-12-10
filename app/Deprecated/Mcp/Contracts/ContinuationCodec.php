<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Contracts;

use App\Deprecated\Mcp\Data\NextAction;
use App\Deprecated\Mcp\Support\McpReadContinuation;

/**
 * @deprecated
 */
interface ContinuationCodec
{
    /**
     * Keeps where a read stopped, and gives the cursor that opens it again.
     */
    public function issue(McpReadContinuation $continuation): string;

    /**
     * The next action that reads on from the position with the selector of that name.
     */
    public function link(McpReadContinuation $position, string $selectorName): NextAction;

    /**
     * Where the read that issued the cursor stopped, for the tool and selector that read on.
     */
    public function open(string $cursor, string $tool, string $selector): McpReadContinuation;
}
