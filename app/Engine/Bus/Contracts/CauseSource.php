<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Data\ChainData;

/**
 * Gives what led to the work of an actor in its turn, such as the messages it read.
 */
interface CauseSource
{
    /**
     * What led to the work the actor does in the run, since its newest turn began.
     *
     * @param  Actor  $actor
     * @param  string  $runId
     * @return list<ChainData>
     */
    public function causesInRun(Actor $actor, string $runId): array;
}
