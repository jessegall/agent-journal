<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\DeleteDriverRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(DeleteDriverRunCommand::class)]
final readonly class DeleteDriverRunHandler extends CommandHandler
{
    /**
     * Deletes the driver run.
     */
    public function handle(DriverRun $run): void
    {
        $run->delete();
    }
}
