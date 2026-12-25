<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ImportToolkitArchive;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\SerializedBy;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Toolkits\Models\ToolkitArchive;
use Domain\Toolkits\Resources\ToolkitArchiveResource;
use Domain\Toolkits\ToolkitsDomain;

/**
 * Saves the programs of a checked release archive as tools.
 *
 * @extends Command<ToolkitArchiveResource>
 */
#[SerializedBy(ToolkitsDomain::class)]
#[PageCommand(PageAccess::Everyone)]
final readonly class ImportToolkitArchiveCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ToolkitArchive::class)]
        public string $archiveId,
    ) {}
}
