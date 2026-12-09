<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReconcileLostRuns;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;

/**
 * The journal marks the runs whose supervisor fell silent as lost.
 *
 * @extends ProcessCommand<int>
 */
#[HandledBy(ReconcileLostRunsHandler::class)]
final readonly class ReconcileLostRunsCommand extends ProcessCommand
{
    /**
     * The most runs one pass marks lost.
     */
    public const int BATCH_LIMIT = 200;

    public function __construct(
        public int $limit = self::BATCH_LIMIT,
    ) {}
}
