<?php

declare(strict_types=1);

namespace App\Shell\Commands\WriteShellCommandReader;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Shell\Exceptions\ShellCommandUnclassified;
use App\Support\Resolver\Attributes\Resolver;

final readonly class WriteShellCommandReaderHandler implements CommandHandler
{
    public function __construct(
        #[Resolver]
        private ShellCommandClassificationResolver $shellCommandClassificationResolver,
    ) {}

    /**
     * Gives the program's classification its reader and answers the classification's id.
     *
     * @throws ShellCommandUnclassified when the project has not classified the program
     */
    public function handle(WriteShellCommandReaderCommand $command): string
    {
        $refusal = ShellCommandUnclassified::program($command->program);
        $classification = $this->shellCommandClassificationResolver->ofProgram($command->program)->optional()->resolve()->getOrThrow($refusal);

        $classification->writeReader($command->reader, $command->dispatchedBy());

        return $classification->id;
    }
}
