<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * An image was retired, so no new start takes it.
 */
final readonly class ProgramImageRetired implements ProgramImageEvent
{
    public function __construct(
        public string $imageId,
    ) {}
}
