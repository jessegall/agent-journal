<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\CreateShellClassification;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Shell\Data\CreateShellClassificationData;

/**
 * Keeps the actions an agent gave for a segment the journal could not classify, for every segment of its shape.
 */
final readonly class CreateShellClassificationCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateShellClassificationData $data,
    ) {}
}
