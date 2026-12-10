<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\MakeShareGatewayDefault;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Sharing\Commands\MoveGatewayDefault\MoveGatewayDefaultCommand;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Concerns\LocksShareInstallation;
use Generator;
use App\Deprecated\Sharing\Commands\MakeShareGatewayDefault\MakeShareGatewayDefaultCommand;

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
