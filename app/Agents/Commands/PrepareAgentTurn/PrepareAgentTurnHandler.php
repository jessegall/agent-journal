<?php

declare(strict_types=1);

namespace App\Agents\Commands\PrepareAgentTurn;

use App\Agents\Commands\ResumeAgent\ResumeAgentCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnAdmission;
use Generator;

/**
 * Resumes the agent's session for the request, then reserves the turn or answers that the live turn comes first.
 */
#[AtomicChildren('A reserved turn belongs to the session it was resumed on.')]
final readonly class PrepareAgentTurnHandler implements CommandHandler
{
    /**
     * @return Generator<int, ResumeAgentCommand|StartTurnCommand, TurnRequest|TurnAdmission, TurnAdmission>
     */
    public function handle(PrepareAgentTurnCommand $command): Generator
    {
        $request = (yield from Child::run(new ResumeAgentCommand($command->request)))->get();

        return (yield from Child::run(new StartTurnCommand($request)))->get();
    }
}
