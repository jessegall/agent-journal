<?php

declare(strict_types=1);

namespace App\Engine\Projects\Commands\CreateProjectLeftover;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Projects\Commands\ProjectLeftoverCommand;
use App\Engine\Projects\Data\CreateProjectLeftoverData;

/**
 * Writes down what is left of the project being deleted, in the same transaction as its delete.
 */
final readonly class CreateProjectLeftoverCommand extends ProjectLeftoverCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $projectId,
        public CreateProjectLeftoverData $data,
    ) {}
}
