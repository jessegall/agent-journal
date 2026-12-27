<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\VerifyToolkitArchive;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Toolkits\Data\VerifyToolkitArchiveData;
use Domain\Toolkits\Resources\ToolkitArchiveResource;

/**
 * Has a release archive downloaded and checked, for the user who wants programs from it.
 *
 * @extends Command<ToolkitArchiveResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class VerifyToolkitArchiveCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public VerifyToolkitArchiveData $data) {}
}
