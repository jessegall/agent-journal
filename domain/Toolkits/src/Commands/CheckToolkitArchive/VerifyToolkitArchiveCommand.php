<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CheckToolkitArchive;

use App\Engine\Bus\UserAuthenticatedCommand;
use Domain\Toolkits\Data\VerifyToolkitArchiveData;

/**
 * Has a release archive downloaded and checked, for the user who wants programs from it.
 */
final readonly class VerifyToolkitArchiveCommand extends UserAuthenticatedCommand
{
    public function __construct(public VerifyToolkitArchiveData $data) {}
}
