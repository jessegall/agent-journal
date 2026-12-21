<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Drivers\Contracts\StartPreparationEvent;

/**
 * An image became the one of its key, which new starts take.
 */
final readonly class DriverImagePublished implements DriverImageEvent, StartPreparationEvent
{
    public function __construct(
        public string $imageId,
    ) {}
}
