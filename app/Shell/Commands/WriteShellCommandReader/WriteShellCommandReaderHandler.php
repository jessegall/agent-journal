<?php

declare(strict_types=1);

namespace App\Shell\Commands\WriteShellCommandReader;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Shell\Exceptions\ShellCommandUnclassified;

final readonly class WriteShellCommandReaderHandler implements CommandHandler
{
    /**
     * Gives the program's classification its reader and answers the classification's id.
     *
     * @throws ShellCommandUnclassified when the project has not classified the program
     */
    public function handle(WriteShellCommandReaderCommand $command): string
    {
        $classification = ShellCommandClassificationResolver::ofProgram($command->program)->optional()->resolve()->getOrElse(null)
            ?? throw ShellCommandUnclassified::program($command->program);

        $classification->writeReader($command->reader, $command->dispatchedBy());

        return $classification->id;
    }
}
