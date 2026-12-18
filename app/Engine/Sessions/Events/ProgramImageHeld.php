<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * A use holds an image, so it is not removed.
 */
final readonly class ProgramImageHeld implements ProgramImageEvent
{
    public function __construct(
        public string $imageId,
    ) {}
}
