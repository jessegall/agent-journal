<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartGithubClone;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The clone worker starts cloning a picked repository: the relay admits only the one-clone credential of this digest.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class StartGithubCloneCommand extends Command
{
    public function __construct(public string $importId, public string $credentialDigest) {}
}
