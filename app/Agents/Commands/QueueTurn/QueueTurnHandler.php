<?php

declare(strict_types=1);

namespace App\Agents\Commands\QueueTurn;

use App\Agents\Jobs\RunSession;
use App\Bus\Contracts\CommandHandler;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class QueueTurnHandler implements CommandHandler
{
    public function __construct(private Dispatcher $jobs) {}

    public function handle(QueueTurnCommand $command): void
    {
        $this->jobs->dispatch(new RunSession($command->request));
    }
}
