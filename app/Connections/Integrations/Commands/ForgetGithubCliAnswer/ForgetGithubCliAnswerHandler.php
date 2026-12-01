<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Commands\ForgetGithubCliAnswer;

use App\Bus\Contracts\CommandHandler;
use App\Models\Hosts\HostInstruction;

final readonly class ForgetGithubCliAnswerHandler implements CommandHandler
{
    public function handle(ForgetGithubCliAnswerCommand $command): void
    {
        HostInstruction::findLocked($command->instructionId)->forgetAnswerFacts();
    }
}
