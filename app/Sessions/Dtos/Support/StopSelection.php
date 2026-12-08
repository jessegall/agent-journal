<?php

declare(strict_types=1);

namespace App\Sessions\Dtos\Support;

use App\Sessions\Dtos\StopIdentity;

/**
 * The stop a caller asks about.
 */
final readonly class StopSelection
{
    public function __construct(public StopIdentity $stop) {}
}
