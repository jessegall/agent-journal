<?php

declare(strict_types=1);

namespace App\Asks\Commands\AdvanceAsk;

use App\Access\Contracts\CleanupAdmission;
use App\Asks\AskEscalation;
use App\Bus\Contracts\CommandHandler;
use App\Models\Asks\Ask;
use App\Models\Asks\AskLevel;
use App\Time\Contracts\ServerClock;

/**
 * Advances the ask under the engine's grant; an ask answered or closed since it was found due is left alone.
 */
final readonly class AdvanceAskHandler implements CommandHandler
{
    public function __construct(
        private CleanupAdmission $access,
        private AskEscalation $escalation,
        private ServerClock $clock,
    ) {}

    public function handle(AdvanceAskCommand $command): void
    {
        $this->access->assertCleanupGranted(AdvanceAskCommand::CLEANUP_SCOPE);
        $ask = Ask::findLockedForCleanup($command->askId);
        $level = AskLevel::findCurrentFor($ask);

        if ($ask->open && $level->result === null) {
            $this->escalation->advance($ask, $level, $this->clock->now());
        }
    }
}
