<?php

declare(strict_types=1);

namespace App\Processes\Readers\Contracts\Work;

use App\Actors\ActorReference;
use App\States\Dtos\WorkReference;
use Carbon\CarbonImmutable;

/**
 * @deprecated
 */
interface WorkProgress
{
    /**
     * When the actor took up the work; none when it never did.
     */
    public function enteredAt(ActorReference $actor, WorkReference $work): CarbonImmutable|null;
}
