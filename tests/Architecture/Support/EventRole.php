<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an event is for, which decides who may send it.
 */
enum EventRole
{
    use ComparesSelf;
    case RecordFact;
    case CommandFact;
    case Request;
    case Projection;
    case Infrastructure;

    /**
     * Whether it is a transition of one row, which only its owning model method raises once migrated.
     */
    public function isRecordFact(): bool
    {
        return $this === self::RecordFact;
    }
}
