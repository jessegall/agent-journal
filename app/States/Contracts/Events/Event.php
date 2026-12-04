<?php

declare(strict_types=1);

namespace App\States\Contracts\Events;

use App\Bus\Results\AfterCommit;

/**
 * Marks a class as an event: something that happened, which Core, a domain or a module raises and others may listen to.
 */
interface Event
{
    /**
     * This event, to be raised once the transaction that raises it commits.
     */
    public function afterCommit(): AfterCommit;
}
