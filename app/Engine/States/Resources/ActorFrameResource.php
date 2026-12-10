<?php

declare(strict_types=1);

namespace App\Engine\States\Resources;

use Spatie\LaravelData\Data;

/**
 * A frame of an actor's stack as it is sent out: which state it holds and where.
 */
final class ActorFrameResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $depth,
        public readonly string $type,
    ) {}
}
