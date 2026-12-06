<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RecordGithubCloneProgress;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Enums\CommandEntry;
use App\Projects\Data\CloneProgressData;
use Domain\Integrations\IntegrationCommand;

/**
 * @extends IntegrationCommand<bool>
 */
#[CommandEntryAttribute(CommandEntry::DriverWorker)]
final readonly class RecordGithubCloneProgressCommand extends IntegrationCommand
{
    public function __construct(public string $importId, public CloneProgressData $progress) {}
}
