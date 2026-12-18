<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CleanProjectLeftover;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectLeftoverCommand;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Resources\ProjectLeftoverResource;

/**
 * Writes down that every volume and folder access of a deleted project is cleaned up.
 *
 * @extends ProjectLeftoverCommand<ProjectLeftoverResource>
 */
final readonly class CleanProjectLeftoverCommand extends ProjectLeftoverCommand
{
    public function __construct(
        #[Target(ProjectLeftover::class)]
        public string $deletedId,
    ) {}
}
