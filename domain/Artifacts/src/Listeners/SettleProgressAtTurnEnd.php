<?php

declare(strict_types=1);

namespace Domain\Artifacts\Listeners;

use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use Domain\Artifacts\Jobs\SettleArtifactProgress;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Looks on the queue for marks to end once a turn, or a command an agent left running, is over.
 */
#[Scoped]
final readonly class SettleProgressAtTurnEnd
{
    public function __construct(private Dispatcher $jobs) {}

    /**
     * Only the stop that ends a turn counts; no other hook call does anything here.
     */
    public function handle(HookCalled|DriverRunEnded|BackgroundProcessEnded $event): void
    {
        if ($event instanceof HookCalled && (! $event->isStop() || ! $event->changesTurn)) {
            return;
        }

        if (Artifact::query()->inProgress()->exists()) {
            $this->jobs->dispatch(new SettleArtifactProgress($event->actorId));
        }
    }
}
