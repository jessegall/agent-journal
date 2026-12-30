<?php

declare(strict_types=1);

namespace App\Mcp;

use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\ToolInvoker;
use Override;
use Throwable;

/**
 * Runs one tool and answers what it throws as the journal words it.
 */
final class JournalToolInvoker extends ToolInvoker
{
    public function __construct(private readonly Tool $tool, private readonly ToolFailureResponder $failures)
    {
        parent::__construct();
    }

    /**
     * The error answer for what the tool threw.
     */
    #[Override]
    protected function toErrorResponse(Throwable $e): Response
    {
        return $this->failures->responseTo($this->tool, $e);
    }
}
