<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Container\Attributes\Scoped;

/**
 * Lets the request act as the actor of a run, and be known as that run's.
 */
#[Scoped]
final readonly class RunEntrance
{
    public function __construct(
        private CurrentActor $current,
        private ActorResolver $actors,
        private CurrentRun $currentRun,
    ) {}

    /**
     * Acts as the run's actor from here on, until the request ends or enters another run.
     */
    public function enter(DriverRun $run): void
    {
        $this->current->actAs($this->actors->actorOf($run->actor_id));

        $this->currentRun->enter($run->asResource());
    }
}
