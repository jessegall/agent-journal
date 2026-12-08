<?php

declare(strict_types=1);

namespace App\Shell\Commands\WriteShellCommandReader;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Shell\Exceptions\ShellCommandUnclassified;
use App\Shell\Models\ShellCommandClassification;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

final readonly class WriteShellCommandReaderHandler implements CommandHandler
{
    /**
     * @param  ShellCommandClassificationResolver<Option<ShellCommandClassification>>  $classification
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(ShellCommandClassificationResolver::OF_PROGRAM)]
        private ShellCommandClassificationResolver $classification,

    ) {}

    /**
     * Gives the program's classification its reader and answers the classification's id.
     *
     * @throws ShellCommandUnclassified when the project has not classified the program
     */
    public function handle(WriteShellCommandReaderCommand $command): ShellCommandClassification
    {
        $found = $this->classification->resolve();

        if ($found->isEmpty()) {
            throw ShellCommandUnclassified::program($command->program);
        }

        $classification = $found->get();

        $classification->writeReader($command->reader, $command->actor());

        return $classification;
    }
}
