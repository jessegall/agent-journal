<?php

declare(strict_types=1);

namespace App\Sharing\Commands\MakeShareGatewayDefault;

use App\Bus\Attributes\Atomic;
use App\Sharing\Commands\MoveGatewayDefault\MoveGatewayDefaultCommand;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Concerns\LocksShareInstallation;
use Generator;

/**
 * Locks the installation, then moves the default to the revision.
 *
 * @deprecated
 */
#[Atomic]
final readonly class MakeShareGatewayDefaultHandler extends SharingCommandHandler
{
    use LocksShareInstallation;

    /**
     * @return Generator<int, MoveGatewayDefaultCommand, mixed, void>
     */
    public function handle(MakeShareGatewayDefaultCommand $command): Generator
    {
        $this->lockedInstallation();

        yield new MoveGatewayDefaultCommand($command->configurationId);
    }
}
