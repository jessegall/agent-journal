<?php

declare(strict_types=1);

namespace App\Agents\Commands\SaveFrameTimes;

use App\Agents\Support\FrameTimeWriter;
use App\Bus\Contracts\CommandHandler;
use App\States\Engine\Engine\EngineAccess;

/**
 * Checks the engine may address every settled frame's stack, then writes all their checkpoints in one statement,
 * without a stack lock.
 */
final readonly class SaveFrameTimesHandler implements CommandHandler
{
    public function __construct(private EngineAccess $access, private FrameTimeWriter $times) {}

    public function handle(SaveFrameTimesCommand $command): void
    {
        $settlements = $command->settlements;

        if (! $this->hasSettlements($settlements)) {
            return;
        }

        foreach ($settlements as $settlement) {
            $this->access->assertTargetOrCleanupGranted(
                $settlement->target,
                SaveFrameTimesCommand::CLEANUP_SCOPE,
            );
        }

        $this->times->write($settlements);
    }

    /** @phpstan-assert-if-true !array{} $settlements */
    private function hasSettlements(mixed $settlements): bool
    {
        return ! ($settlements === []);
    }
}
