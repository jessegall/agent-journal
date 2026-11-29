<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Commands\AcknowledgeTurnRequest;

use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\AgentRuntime;
use App\Models\Drivers\DriverRequest;
use App\Time\Contracts\ServerClock;

/**
 * Marks each staged or applying turn request of the session's runtime as answered by activity now; a session without a runtime
 * has none.
 */
final readonly class AcknowledgeTurnRequestHandler implements CommandHandler
{
    public function __construct(private ServerClock $clock, private DriverCatalogue $drivers) {}

    public function handle(AcknowledgeTurnRequestCommand $command): void
    {
        $runtime = AgentRuntime::findForSession($command->sessionId);

        // A turn's turn request settles when its turn ends, so its hooks' activity leaves it open, as its driver says.
        if ($runtime === null || ! $this->drivers->forRuntime($runtime)->isTurnRequestSettledByActivity()) {
            return;
        }

        DriverRequest::query()
            ->ofAgentRuntime($runtime->id)
            ->withOperation(DriverOperation::RequestTurn)
            ->withAnyProgress([RequestProgress::Staged, RequestProgress::Applying])
            ->lockForUpdate()
            ->get()
            ->each(fn (DriverRequest $turnRequest) => $turnRequest->acknowledgeActivityAt($this->clock->now()));
    }
}
