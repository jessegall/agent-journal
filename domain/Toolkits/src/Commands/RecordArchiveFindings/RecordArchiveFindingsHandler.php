<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\RecordArchiveFindings;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Data\ArchiveFindingsData;
use Domain\Toolkits\Models\ToolkitArchive;

#[Handles(RecordArchiveFindingsCommand::class)]
final readonly class RecordArchiveFindingsHandler extends CommandHandler
{
    /**
     * Records the findings on the archive.
     */
    public function handle(ToolkitArchive $archive, ArchiveFindingsData $data): ToolkitArchive
    {
        $archive->recordFindings($data);

        return $archive;
    }
}
