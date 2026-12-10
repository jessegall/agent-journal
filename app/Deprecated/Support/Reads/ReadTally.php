<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Reads;

use App\Deprecated\Support\Reads\Dtos\ReadCount;

/**
 * The running counts of one open measurement.
 *
 * @deprecated
 */
final class ReadTally
{
    private int $modelsLoaded = 0;

    private int $queriesRun = 0;

    private int $queriesRefused = 0;

    private int $queriesCompleted = 0;

    public function addQuery(): void
    {
        $this->queriesRun++;
    }

    public function addRefusedQuery(): void
    {
        $this->queriesRefused++;
    }

    public function addCompletedQuery(): void
    {
        $this->queriesCompleted++;
    }

    public function addModel(): void
    {
        $this->modelsLoaded++;
    }

    public function counts(): ReadCount
    {
        return new ReadCount(
            modelsLoaded: $this->modelsLoaded,
            queriesRun: $this->queriesRun,
            queriesRefused: $this->queriesRefused,
            queriesCompleted: $this->queriesCompleted,
        );
    }
}
