<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ImportToolkitArchive;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\SerializedCommand;
use App\Engine\Bus\UserAuthenticatedCommand;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Models\ToolkitArchive;
use Domain\Toolkits\Resources\ToolkitArchiveResource;
use Override;

/**
 * Saves the programs of a checked release archive as tools.
 *
 * @extends UserAuthenticatedCommand<ToolkitArchiveResource>
 */
final readonly class ImportToolkitArchiveCommand extends UserAuthenticatedCommand implements SerializedCommand
{
    public function __construct(
        #[Target(ToolkitArchive::class)]
        public string $archiveId,
    ) {}

    #[Override]
    public static function lockName(): string
    {
        return CatalogueCommand::lockName();
    }
}
