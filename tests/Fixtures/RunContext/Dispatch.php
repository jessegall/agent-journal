<?php

declare(strict_types=1);

namespace Tests\Fixtures\RunContext;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Records\Commands\InstallNumbers\InstallNumbersCommand;

function dispatch(
    JournalCommandDispatcher $journal,
    CommandBus $bus,
    StartAgentCommand $command,
): void {
    $journal->run(new InstallNumbersCommand());
    $bus->run($command);
    $journal->run($command);
}
