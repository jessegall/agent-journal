<?php

declare(strict_types=1);

namespace Domain\Memory\Dtos\Support;

use App\Actors\ActorReference;
use App\Support\Resolver\RecordPage;

/**
 * One page of an actor's own memories.
 *
 * @deprecated
 */
final readonly class MemoryPageSelection
{
    public function __construct(
        public ActorReference $owner,
        public RecordPage $page,
    ) {}
}
