<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Drivers\Contracts\AgentRuntimeContinuer;
use App\Agents\Drivers\Work\RuntimeWorkerNotifier;
use App\Contracts\Events\Listener;
use App\Events\Sessions\DriverRequestAccepted;
use App\Models\Drivers\DriverRequest;

/**
 * Wakes the worker of the request's runtime once the accepted request is committed, so it takes the request up.
 */
final readonly class WakeWorkerForRequest implements AgentRuntimeContinuer, Listener
{
    public function __construct(private RuntimeWorkerNotifier $workers) {}

    public function handle(DriverRequestAccepted $fact): void
    {
        $this->workers->wake(DriverRequest::query()->withRuntime()->whereKey($fact->requestId)->sole()->runtime);
    }

    public function runtimeOf(object $fact): string|null
    {
        if (! $fact instanceof DriverRequestAccepted) {
            return null;
        }

        return DriverRequest::query()->findOrFail($fact->requestId)->agent_runtime_id;
    }
}
