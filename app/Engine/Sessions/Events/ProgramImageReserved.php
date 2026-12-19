<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * An image is reserved for its build, or its reservation is renewed.
 */
final readonly class ProgramImageReserved implements ProgramImageEvent
{
    public function __construct(
        public string $imageId,
    ) {}
}
