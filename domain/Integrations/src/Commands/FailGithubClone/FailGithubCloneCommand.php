<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FailGithubClone;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * The clone of a picked repository failed for the reason given: the clone ends and its managed folder stays empty.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class FailGithubCloneCommand extends Command
{
    /**
     * @param  list<string>  $details
     */
    public function __construct(
        public string $importId,
        public string $failure,
        public array $details = [],
    ) {}
}
