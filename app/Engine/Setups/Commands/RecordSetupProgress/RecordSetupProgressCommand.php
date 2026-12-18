<?php

declare(strict_types=1);

namespace App\Engine\Setups\Commands\RecordSetupProgress;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Resources\SetupRunResource;

/**
 * Records that the acting actor reached a step of a setup, or skipped, finished or began it again.
 *
 * @extends Command<SetupRunResource>
 */
final readonly class RecordSetupProgressCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $setup,
        public RecordSetupProgressData $data,
    ) {}
}
