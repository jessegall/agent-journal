<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteEarlierInstall;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\UnusedVolume;

/**
 * Deletes all that an earlier install of the journal left: the volume named and every other one of the same install.
 *
 * @extends ProjectCommand<null>
 */
#[PageCommand(PageAccess::Owners, PageOutcome::List)]
final readonly class DeleteEarlierInstallCommand extends ProjectCommand
{
    public function __construct(
        #[Target(UnusedVolume::class)]
        public string $volumeId,
    ) {}
}
