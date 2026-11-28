<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Drivers\Contracts\AgentRuntimeContinuer;
use App\Agents\Drivers\Work\RuntimeWorkers;
use App\Bus\Attributes\RetriedWhenItFails;
use App\Contracts\Events\Listener;
use App\Events\Sessions\DriverRequestApplied;
use App\Models\Drivers\DriverRequest;

/**
 * A request that was applied may release the ones behind it, as an interrupt releases the runtime's held work, so
 * the workers that take them are woken to claim what comes next.
 */
#[RetriedWhenItFails]
final readonly class WakeWorkerForNextRequest implements AgentRuntimeContinuer, Listener
{
    public function __construct(private RuntimeWorkers $workers) {}

    public function handle(DriverRequestApplied $fact): void
    {
        $this->workers->wake(DriverRequest::query()->withRuntime()->whereKey($fact->requestId)->sole()->runtime);
    }

    public function runtimeOf(object $fact): string|null
    {
        if (! $fact instanceof DriverRequestApplied) {
            return null;
        }

        return DriverRequest::query()->findOrFail($fact->requestId)->agent_runtime_id;
    }
}
