<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CheckToolkitArchive;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalog\CatalogEntrySource;
use Domain\Toolkits\Data\ArchiveFileData;
use Domain\Toolkits\Data\CheckToolkitArchiveData;
use Domain\Toolkits\Jobs\InspectToolkitArchive;
use Domain\Toolkits\Models\ToolkitArchive;
use Generator;

#[Handles(CheckToolkitArchiveCommand::class)]
final readonly class CheckToolkitArchiveHandler extends CommandHandler
{
    public function __construct(private CatalogEntrySource $catalog) {}

    /**
     * Keeps the archive and sends the job that checks it.
     *
     * @return Generator<int, InspectToolkitArchive, mixed, ToolkitArchive>
     */
    public function handle(Actor $actor, CheckToolkitArchiveData $data): Generator
    {
        $commands = array_map(static fn (ArchiveFileData $program): string => $program->command, $data->programs);
        $archive = ToolkitArchive::create($actor, $this->catalog->programOwners($commands), $data);

        yield new InspectToolkitArchive($archive->id);

        return $archive;
    }
}
