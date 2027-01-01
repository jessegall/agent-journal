<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Terminals\Dto\WaiterAbilities;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the run of the driver a waiter stands beside, as it is now.
 */
final readonly class WaiterRunReader
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * The run with whether its driver works on a turn.
     */
    public function read(string $runId): DriverRunContract
    {
        $filters = DriverRunFilters::all()->only($runId)->withActivity();

        return $this->runs->findFirst($filters)->getOrThrow(new NotFoundHttpException());
    }

    /**
     * Whether the driver works on a turn now; never for a waiter without room for a line, which takes none either way.
     */
    public function isWorkingBeside(DriverRunContract $run, WaiterAbilities $waiter): bool
    {
        if ($waiter->isFull() || ! $run->mayWorkOnTurn()) {
            return false;
        }

        return $this->read($run->id)->isWorkingOnTurn();
    }
}
