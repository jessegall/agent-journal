<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ForgetRunSubjects;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(ForgetRunSubjectsCommand::class)]
final readonly class ForgetRunSubjectsHandler extends CommandHandler
{
    /**
     * Takes away every subject that reached an earlier turn.
     */
    public function handle(ForgetRunSubjectsCommand $command, DriverRun $run): void
    {
        $run->forgetSubjects();
    }
}
