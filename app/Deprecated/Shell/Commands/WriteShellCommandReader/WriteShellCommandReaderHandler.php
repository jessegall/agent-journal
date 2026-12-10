<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\WriteShellCommandReader;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Deprecated\Shell\Exceptions\ShellCommandUnclassified;
use App\Deprecated\Shell\Models\ShellCommandClassification;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;
use App\Deprecated\Shell\Commands\WriteShellCommandReader\WriteShellCommandReaderCommand;

/**
 * @deprecated
 */
final readonly class WriteShellCommandReaderHandler implements CommandHandler
{
    /**
     * @param  ShellCommandClassificationResolver<Option<ShellCommandClassification>>  $classification
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private ShellCommandClassificationResolver $classification,

    ) {}

    /**
     * Gives the program's classification its reader and answers the classification's id.
     *
     * @throws ShellCommandUnclassified when the project has not classified the program
     */
    public function handle(WriteShellCommandReaderCommand $command): ShellCommandClassification
    {
        $found = $this->classification->ofProgram($command->program)->resolve();

        if ($found->isEmpty()) {
            throw ShellCommandUnclassified::program($command->program);
        }

        $classification = $found->get();

        $classification->writeReader($command->reader, $command->actor());

        return $classification;
    }
}
