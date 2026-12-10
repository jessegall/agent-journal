<?php

declare(strict_types=1);

namespace App\Agents\Commands\PrepareAgentTurn;

use App\Agents\Commands\ResumeAgent\ResumeAgentCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnAdmission;
use Generator;

/**
 * Resumes the agent's session for the request, then reserves the turn or answers that the live turn comes first.
 *
 * @deprecated
 */
#[Atomic]
final readonly class PrepareAgentTurnHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, ResumeAgentCommand|StartTurnCommand, TurnRequest|TurnAdmission, TurnAdmission>
     */
    public function handle(PrepareAgentTurnCommand $command): Generator
    {
        $request = yield from $this->childResult(new ResumeAgentCommand($command->request));

        return yield from $this->childResult(new StartTurnCommand($request));
    }
}
