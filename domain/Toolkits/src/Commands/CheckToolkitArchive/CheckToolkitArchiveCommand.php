<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CheckToolkitArchive;

use App\Engine\Bus\UserAuthenticatedCommand;
use Domain\Toolkits\Data\CheckToolkitArchiveData;

/**
 * Has a release archive downloaded and checked, for the person who wants programs from it.
 */
final readonly class CheckToolkitArchiveCommand extends UserAuthenticatedCommand
{
    public function __construct(public CheckToolkitArchiveData $data) {}
}
