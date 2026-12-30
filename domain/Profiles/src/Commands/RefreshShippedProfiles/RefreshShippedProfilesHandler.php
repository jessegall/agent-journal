<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RefreshShippedProfiles;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Profiles\Jobs\WriteShippedProfiles;
use Generator;

/**
 * Sends the job that writes the shipped profiles once the change is stored.
 */
#[Handles(RefreshShippedProfilesCommand::class)]
final readonly class RefreshShippedProfilesHandler extends CommandHandler
{
    /**
     * Sends the job.
     *
     * @param  RefreshShippedProfilesCommand  $command
     * @return Generator<int, WriteShippedProfiles>
     */
    public function handle(RefreshShippedProfilesCommand $command): Generator
    {
        yield new WriteShippedProfiles();
    }
}
