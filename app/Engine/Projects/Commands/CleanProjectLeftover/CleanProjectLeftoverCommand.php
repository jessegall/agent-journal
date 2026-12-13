<?php

declare(strict_types=1);

namespace App\Engine\Projects\Commands\CleanProjectLeftover;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Projects\Commands\ProjectLeftoverCommand;
use App\Engine\Projects\Models\ProjectLeftover;

/**
 * Writes down that every volume and folder access of a deleted project is cleaned up.
 */
final readonly class CleanProjectLeftoverCommand extends ProjectLeftoverCommand
{
    public function __construct(
        #[Target(ProjectLeftover::class)]
        public string $deletedId,
    ) {}
}
