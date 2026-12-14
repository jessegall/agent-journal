<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A record whose open pages follow it: its list and its reader are read again after each event that changes what they show.
 */
interface LiveRecord
{
    /**
     * The event groups that change what the record shows.
     *
     * @return list<class-string>
     */
    public static function invalidatedBy(): array;
}
