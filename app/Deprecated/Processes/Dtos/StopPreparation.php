<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Agents\Dtos\AgentText;
use App\Agents\Enums\StopPreparationStatus;
use Spatie\LaravelData\Dto;

/**
 * How preparing a stop came out: its state and what the actor is told.
 *
 * @deprecated
 */
final class StopPreparation extends Dto
{
    private function __construct(
        public readonly StopPreparationStatus $status,
        public readonly AgentText $message,
    ) {}

    public static function preparing(): self
    {
        return new self(StopPreparationStatus::Preparing, AgentText::of('core.stop.script_waits'));
    }

    public static function finalVerifications(): self
    {
        return new self(StopPreparationStatus::FinalVerifications, AgentText::of('core.stop.checks_running'));
    }

    /**
     * The script sent the agent back with the evidence of its last step.
     */
    public static function returnToActor(string $evidence): self
    {
        $agentText = AgentText::of('core.stop.script_returned', ['evidence' => $evidence]);

        return new self(StopPreparationStatus::ReturnToActor, $agentText);
    }

    /**
     * The work is held for repair for the reason given.
     */
    public static function held(string $reason): self
    {
        $agentText = AgentText::of('core.stop.script_held', ['reason' => $reason]);

        return new self(StopPreparationStatus::Held, $agentText);
    }
}
