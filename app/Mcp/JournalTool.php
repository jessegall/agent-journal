<?php

declare(strict_types=1);

namespace App\Mcp;

use Laravel\Mcp\Server\Tool;
use Override;

/**
 * A tool of the journal, whose Description attribute holds the key of its text.
 */
abstract class JournalTool extends Tool
{
    /**
     * What the tool does, as an agent reads it.
     */
    #[Override]
    public function description(): string
    {
        return __(parent::description());
    }
}
