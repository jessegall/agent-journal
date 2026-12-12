<?php

declare(strict_types=1);

namespace App\Engine\Setups\Commands\UpdateSetupRun;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Setups\Data\UpdateSetupRunData;

/**
 * Records that the acting actor reached a step of a setup, or skipped, finished or began it again.
 */
final readonly class UpdateSetupRunCommand extends Command implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public string $setup,
        public UpdateSetupRunData $data,
    ) {}
}
