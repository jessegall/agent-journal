<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\AddRunSubject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(AddRunSubjectCommand::class)]
final readonly class AddRunSubjectHandler extends CommandHandler
{
    /**
     * Adds the subject to those of the turn.
     */
    public function handle(AddRunSubjectCommand $command, DriverRun $run): void
    {
        $run->addSubject($command->subject);
    }
}
