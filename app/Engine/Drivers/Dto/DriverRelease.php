<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Drivers\Enums\DriverReleaseStatus;

/**
 * A release of a driver the journal found by itself, with how far it is.
 */
final readonly class DriverRelease
{
    public function __construct(public string $version, public DriverReleaseStatus $status) {}
}
