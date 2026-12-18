<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * Docker no longer holds an image.
 */
final readonly class ProgramImageRemoved implements ProgramImageEvent
{
    public function __construct(
        public string $imageId,
    ) {}
}
