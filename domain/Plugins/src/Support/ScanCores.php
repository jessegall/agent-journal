<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Machine\MachineShares;
use App\Engine\Shell\ProcessQueue;

/**
 * How many processors a scan of a project may use now.
 */
final readonly class ScanCores
{
    private const int CORES_AT_MOST = 2;

    public function __construct(private ProcessQueue $queue, private MachineShares $shares) {}

    /**
     * Two where the machine has them to spare, else one.
     */
    public function now(): int
    {
        if (! $this->queue->hasRoomToSpare()) {
            return 1;
        }

        return min(self::CORES_AT_MOST, $this->shares->coresPerContainer()->getOrElse(1));
    }
}
