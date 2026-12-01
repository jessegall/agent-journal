<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Drivers\Contracts\AgentRuntimeContinuer;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Drivers\Work\RuntimeWorkerNotifier;
use App\Contracts\Events\Listener;
use App\Events\Sessions\AgentRuntimeHeld;
use App\Models\Agents\AgentRuntime;

/**
 * A released hold continues its agent: work that waited while it was held, such as the turn a message asked for after
 * Stop, opens now rather than waiting for something else to wake the runtime.
 */
final readonly class ContinueAgentForReleasedHold implements AgentRuntimeContinuer, Listener
{
    public function __construct(private DriverCatalogue $drivers, private RuntimeWorkerNotifier $workers) {}

    public function handle(AgentRuntimeHeld $fact): void
    {
        if ($fact->reason !== PauseReason::None) {
            return;
        }

        $runtime = AgentRuntime::query()->findOrFail($fact->runtimeId);
        $this->drivers->forRuntime($runtime)->continueAgent($runtime);
        $this->workers->wake($runtime);
    }

    public function runtimeOf(object $fact): string|null
    {
        if ($fact instanceof AgentRuntimeHeld) {
            return $fact->runtimeId;
        }

        return null;
    }
}
