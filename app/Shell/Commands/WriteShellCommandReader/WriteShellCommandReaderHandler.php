<?php

declare(strict_types=1);

namespace App\Shell\Commands\WriteShellCommandReader;

use App\Bus\Contracts\CommandHandler;
use App\Shell\Exceptions\ShellCommandUnclassified;
use App\Shell\Models\ShellCommandClassification;

final readonly class WriteShellCommandReaderHandler implements CommandHandler
{
    /**
     * Gives the program's classification its reader and answers the classification's id.
     *
     * @throws ShellCommandUnclassified when the project has not classified the program
     */
    public function handle(WriteShellCommandReaderCommand $command): string
    {
        $classification = ShellCommandClassification::findOfProgram($command->program)
            ?? throw ShellCommandUnclassified::program($command->program);

        $classification->writeReader($command->reader, $command->dispatchedBy());

        return $classification->id;
    }
}
