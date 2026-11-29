<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Hosts\Contracts\DriverImageEvent;

/**
 * A refused driver image goes back to be built and checked again, as its host now runs another release than the one
 * that refused it.
 */
final readonly class DriverImageReconsidered implements DriverImageEvent
{
    public function __construct(public string $hostDriverImageId) {}
}
