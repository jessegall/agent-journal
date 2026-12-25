<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DeleteUnusedVolume;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\UnusedVolume;

/**
 * Deletes one volume that another journal, or an earlier install of this one, made.
 *
 * @extends ProjectCommand<null>
 */
#[PageCommand(PageAccess::Owners, PageOutcome::List)]
final readonly class DeleteUnusedVolumeCommand extends ProjectCommand
{
    public function __construct(
        #[Target(UnusedVolume::class)]
        public string $volumeId,
    ) {}
}
