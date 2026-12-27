<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\VerifyToolkitArchive;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Data\VerifyToolkitArchiveData;
use Domain\Toolkits\Jobs\InspectToolkitArchive;
use Domain\Toolkits\Models\ToolkitArchive;
use Generator;

#[Handles(VerifyToolkitArchiveCommand::class)]
final readonly class VerifyToolkitArchiveHandler extends CommandHandler
{
    /**
     * Keeps the archive and sends the job that checks it.
     *
     * @param  Actor  $actor
     * @param  VerifyToolkitArchiveData  $data
     * @return Generator<int, InspectToolkitArchive, mixed, ToolkitArchive>
     */
    public function handle(Actor $actor, VerifyToolkitArchiveData $data): Generator
    {
        $archive = ToolkitArchive::create($actor, $data);

        yield new InspectToolkitArchive($archive->id);

        return $archive;
    }
}
