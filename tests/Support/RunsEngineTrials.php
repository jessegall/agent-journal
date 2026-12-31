<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Foundation\Application;
use Tests\Support\Dispatching\EngineTrial;

/**
 * The one way to an engine trial: it is closed when the closure ends, also when it fails. The test commits real rows, as
 * the engine listens and publishes on a session of its own.
 */
trait RunsEngineTrials
{
    /**
     * Runs the closure with a trial of that many dispatchers, and closes the trial after it.
     *
     * @param  int  $entries
     * @param  Closure(EngineTrial): void  $during
     * @return void
     */
    protected function engineTrial(int $entries, Closure $during): void
    {
        $make = Closure::bind(
            static fn (Application $app): EngineTrial => new EngineTrial($app, $entries),
            null,
            EngineTrial::class,
        );
        $trial = $make($this->app);

        try {
            $during($trial);
        } finally {
            $trial->close();
        }
    }

    /**
     * @return list<string|null>
     */
    protected function connectionsToTransact(): array
    {
        return [];
    }
}
