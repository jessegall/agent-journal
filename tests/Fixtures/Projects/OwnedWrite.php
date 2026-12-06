<?php

declare(strict_types=1);

namespace Tests\Fixtures\Projects;

use App\Projects\ProjectTarget;
use App\Bus\Command;
use App\Projects\Dtos\ProjectOwner;

/**
 * A write of a record of the owner given, as a guard test hands it to the project guard alone.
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
