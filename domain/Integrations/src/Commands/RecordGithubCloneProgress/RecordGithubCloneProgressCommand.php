<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RecordGithubCloneProgress;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Projects\Data\CloneProgressData;
use Domain\Integrations\IntegrationCommand;

/**
 * @extends IntegrationCommand<bool>
 */
#[HandledBy(RecordGithubCloneProgressHandler::class)]
#[CommandEntryAttribute(CommandEntry::DriverWorker, 'repository clone')]
final readonly class RecordGithubCloneProgressCommand extends IntegrationCommand
{
    public function __construct(public string $importId, public CloneProgressData $progress) {}
}
