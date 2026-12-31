<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use Domain\Chat\Data\ChatAuthorData;

/**
 * What every entry made of a mark has: its id, position, time and writer.
 */
final readonly class EntryHead
{
    public function __construct(
        public string $id,
        public string $position,
        public string $at,
        public string $actorId,
        public ChatAuthorData $author,
    ) {}
}
