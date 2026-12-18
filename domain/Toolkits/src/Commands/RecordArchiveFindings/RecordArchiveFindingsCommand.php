<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RecordArchiveFindings;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Toolkits\Data\ArchiveFindingsData;
use Domain\Toolkits\Models\ToolkitArchive;
use Domain\Toolkits\Resources\ToolkitArchiveResource;

/**
 * Keeps what the check of a release archive found.
 *
 * @extends Command<ToolkitArchiveResource>
 */
final readonly class RecordArchiveFindingsCommand extends Command
{
    public function __construct(
        #[Target(ToolkitArchive::class)]
        public string $archiveId,
        public ArchiveFindingsData $data,
    ) {}
}
