<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use App\Mcp\CommandTool;
use Override;

/**
 * A tool that changes a process and answers with how far that process is then, in the words of processes_read.
 */
abstract class ProcessCommandTool extends CommandTool
{
    public function __construct(private readonly ProcessReader $processes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if (! $result instanceof ProcessResource) {
            return parent::outputOf($result);
        }

        return $this->processes->progressOf($result)->detailsAt(now());
    }
}
