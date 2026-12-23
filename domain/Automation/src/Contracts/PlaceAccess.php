<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Actors\Contracts\Actor;

/**
 * Decides who may see and who may change what stands in the records of one type. The domain that owns those records
 * supplies it, marked with #[ForRecord].
 */
interface PlaceAccess
{
    /**
     * Whether the actor may read the record.
     */
    public function mayRead(Actor $actor, string $recordId): bool;

    /**
     * Whether the actor may write in the record.
     */
    public function mayWrite(Actor $actor, string $recordId): bool;
}
