<?php

declare(strict_types=1);

namespace Domain\Documents\Contracts\Documents;

use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;

/**
 * @deprecated
 */
interface DocumentPager
{
    /**
     * The document as a tool answer, in the part the arguments ask for.
     */
    public function document(int|string $id, ToolArgumentSet $arguments): ToolResult;
}
