<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FailGithubClone;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Integrations\IntegrationCommand;

/**
 * The clone of a picked repository failed for the reason given: the clone ends and its managed folder stays empty.
 *
 * @extends IntegrationCommand<null>
 */
#[HandledBy(FailGithubCloneHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'repository clone')]
final readonly class FailGithubCloneCommand extends IntegrationCommand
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
