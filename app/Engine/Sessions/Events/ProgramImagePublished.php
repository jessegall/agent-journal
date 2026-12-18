<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * An image became the one of its key, which new starts take.
 */
final readonly class ProgramImagePublished implements ProgramImageEvent
{
    public function __construct(
        public string $imageId,
    ) {}
}
