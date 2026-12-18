<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReleaseProjectDocker;

use App\Engine\Bus\Command;
use Domain\Projects\Data\ReleaseProjectDockerData;

/**
 * Lets go of the project folder's Docker the container held, before the container is removed.
 *
 * @extends Command<null>
 */
final readonly class ReleaseProjectDockerCommand extends Command
{
    public function __construct(public ReleaseProjectDockerData $data) {}
}
