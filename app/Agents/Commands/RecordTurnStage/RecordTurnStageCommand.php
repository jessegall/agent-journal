<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordTurnStage;

use App\Agents\AgentCommand;
use App\Bus\Attributes\HandledBy;
use App\Sessions\Enums\TurnStage;

/**
 * Keeps the moment a turn reached a stage its driver reports through a hook; only the turn state runs it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(RecordTurnStageHandler::class)]
final readonly class RecordTurnStageCommand extends AgentCommand
{
    public function __construct(
        public string $sessionId,
        public string $turnId,
        public TurnStage $stage,
    ) {}
}
