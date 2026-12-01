<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Drivers\Contracts\AgentRuntimeContinuer;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Drivers\Work\RuntimeWorkerNotifier;
use App\Contracts\Events\Listener;
use App\Events\Sessions\AgentHoldReleased;
use App\Models\Agents\AgentRuntime;

/**
 * A Resume that took a Stop's hold off the session's stack continues its agent: work that waited while it was held,
 * such as a turn a delivery asked for, opens now rather than waiting for something else to wake the runtime.
 */
final readonly class ContinueAgentForResumedStop implements AgentRuntimeContinuer, Listener
{
    public function __construct(private DriverCatalogue $drivers, private RuntimeWorkerNotifier $workers) {}

    public function handle(AgentHoldReleased $fact): void
    {
        if ($fact->hold !== PauseReason::Interrupted) {
            return;
        }

        $runtime = AgentRuntime::query()->findOrFail($fact->runtimeId);
        $this->drivers->forRuntime($runtime)->continueAgent($runtime);
        $this->workers->wake($runtime);
    }

    public function runtimeOf(object $fact): string|null
    {
        if ($fact instanceof AgentHoldReleased) {
            return $fact->runtimeId;
        }

        return null;
    }
}
