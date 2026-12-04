<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RecordGithubCloneProgress;

use App\Bus\Attributes\Entry;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;
use App\Projects\Data\CloneProgressData;

/**
 * @extends Command<bool>
 */
#[Entry(CommandEntry::DriverWorker)]
final readonly class RecordGithubCloneProgressCommand extends Command
{
    public function __construct(public string $importId, public CloneProgressData $progress) {}
}
