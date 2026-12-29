<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use Illuminate\Support\Defer\DeferredCallbackCollection;

/**
 * Keeps the work that follows an answer from running, so a test sees only what was done before it.
 */
trait HoldsDeferredWork
{
    private function holdDeferredWork(): void
    {
        $held = new class extends DeferredCallbackCollection
        {
            public function invokeWhen(Closure|null $when = null): void {}
        };

        $this->app->instance(DeferredCallbackCollection::class, $held);
    }
}
