<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReconcileLostRuns;

use App\Deprecated\Processes\ProcessCommand;

/**
 * The journal marks the runs whose supervisor fell silent as lost.
 *
 * @extends ProcessCommand<int>
 *
 * @deprecated
 */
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
