<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Options\Option;
use App\Engine\States\Contracts\CurrentWalk;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Reads the run an actor has open, once for all states of one walk. The next walk reads it again, as it can have ended.
 */
#[Scoped]
final readonly class OpenRunReader implements Contracts\OpenRunReader
{
    public function __construct(private DriverRunStore $runs, private CurrentWalk $walk) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openRunOf(string $actorId): Option
    {
        $filters = DriverRunFilters::byActors($actorId)->open()->withMachineRun();

        return $this->walk->remember("open-run:{$actorId}", fn (): Option => $this->runs->findFirst($filters));
    }
}
