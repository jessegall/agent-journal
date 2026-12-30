<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * New kinds of slow queries of the past hour are for the agents that work on the code of the journal.
 */
final readonly class SlowQueriesSummed implements BusMessage
{
    /**
     * @param  list<string>  $actorIds  the agents that are told
     * @param  int  $count  how many kinds were new
     */
    public function __construct(public array $actorIds, public int $count) {}
}
