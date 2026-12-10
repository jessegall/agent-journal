<?php

declare(strict_types=1);

namespace Domain\Actors\Resources;

use Spatie\LaravelData\Data;

/**
 * An actor as it is sent out: its key.
 */
final class ActorResource extends Data
{
    public function __construct(public readonly string $key) {}
}
