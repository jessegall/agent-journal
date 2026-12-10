<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Agents\Events\StateTypesRequested;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Registers a test's own state types before the registry is built.
 */
trait RegistersTestStates
{
    /**
     * @param  class-string<AgentState>  $stateClass
     */
    private function registerTestState(string $key, string $stateClass, int $schemaVersion = 1): void
    {
        $this->app->make(Dispatcher::class)->listen(
            StateTypesRequested::class,
            fn (StateTypesRequested $event) => $event->registry->register(
                RegisteredStateType::named($key, $stateClass, $schemaVersion),
            ),
        );
    }
}
