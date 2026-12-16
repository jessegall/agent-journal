<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ImportToolkitArchive;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\SerializesCommands;
use App\Engine\Bus\UserAuthenticatedCommand;
use Domain\Toolkits\Commands\CatalogCommand;
use Domain\Toolkits\Models\ToolkitArchive;
use Override;

/**
 * Saves the programs of a checked release archive as tools.
 */
final readonly class ImportToolkitArchiveCommand extends UserAuthenticatedCommand implements SerializesCommands
{
    public function __construct(
        #[Target(ToolkitArchive::class)]
        public string $archiveId,
    ) {}

    #[Override]
    public static function lockName(): string
    {
        return CatalogCommand::lockName();
    }
}
