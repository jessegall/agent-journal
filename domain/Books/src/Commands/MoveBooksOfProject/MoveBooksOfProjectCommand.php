<?php

declare(strict_types=1);

namespace Domain\Books\Commands\MoveBooksOfProject;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Books\Commands\BookCommand;

/**
 * Takes every book out of a project that was joined to another.
 *
 * @extends BookCommand<null>
 */
#[InternalCommand]
final readonly class MoveBooksOfProjectCommand extends BookCommand
{
    public function __construct(
        public string $projectId,
        public string $destinationId,
    ) {}
}
