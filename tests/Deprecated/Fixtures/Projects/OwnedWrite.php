<?php

declare(strict_types=1);

namespace Tests\Fixtures\Projects;

use App\Deprecated\Bus\Command;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\ProjectTarget;

/**
 * A write of a record of the owner given, which targets that project, or Global.
 *
 * @extends Command<null>
 */
final readonly class OwnedWrite extends Command implements ProjectTarget
{
    public function __construct(private ProjectOwner $writtenOwner) {}

    public function owner(): ProjectOwner
    {
        return $this->writtenOwner;
    }
}
