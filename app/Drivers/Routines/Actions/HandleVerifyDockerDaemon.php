<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Docker\ContainerOwnership;

final readonly class HandleVerifyDockerDaemon
{
    public function __construct(private ContainerOwnership $ownership) {}

    public function run(): bool
    {
        return $this->ownership->isVerified();
    }
}
