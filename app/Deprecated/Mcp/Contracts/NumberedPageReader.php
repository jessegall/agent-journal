<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Contracts;

use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Exceptions\ContinuationInvalid;
use App\Deprecated\Mcp\Exceptions\ContinuationStale;
use App\Deprecated\Mcp\Support\ListedPage;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use Closure;

/**
 * Answers a numbered list tool: a first page read from the tool's filters, or the continuation of a page the byte
 * budget shortened.
 *
 * @deprecated
 */
interface NumberedPageReader
{
    /**
     * @param  Closure(ToolArgumentSet): array<string, mixed>  $filtersOf  the first-page filters, with the page number
     *                                                                     under page
     * @param  Closure(ToolArgumentSet): ListedPage  $read  the owner's reader for those filters
     *
     * @throws ContinuationInvalid
     * @throws ContinuationStale
     */
    public function reply(string $tool, ToolArgumentSet $arguments, Closure $filtersOf, Closure $read): ToolResult;
}
