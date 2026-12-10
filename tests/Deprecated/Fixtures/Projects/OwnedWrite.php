<?php

declare(strict_types=1);

namespace Tests\Fixtures\Projects;

use App\Bus\Command;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;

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
