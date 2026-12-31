<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\LookForNewVersion;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Jobs\LookForNewVersion;
use Generator;

#[Handles(LookForNewVersionCommand::class)]
final readonly class LookForNewVersionHandler extends CommandHandler
{
    /**
     * Asks after the commit, so no page waits for the repository.
     *
     * @param  LookForNewVersionCommand  $command
     * @return Generator<int, LookForNewVersion, mixed, null>
     */
    public function handle(LookForNewVersionCommand $command): Generator
    {
        yield new LookForNewVersion($command->extensionId);

        return null;
    }
}
