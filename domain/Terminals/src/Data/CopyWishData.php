<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;

/**
 * A wish to remove the copy of a child agent, which waits for its machine to look at it.
 */
final class CopyWishData extends JournalData
{
    /**
     * @param  string  $askerActorId
     * @param  list<string>  $lostFiles  the loose files that may be lost
     * @param  string  $askedAt
     */
    public function __construct(
        public readonly string $askerActorId,
        public readonly array $lostFiles,
        public readonly string $askedAt,
    ) {}
}
