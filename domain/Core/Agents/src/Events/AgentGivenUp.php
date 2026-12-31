<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;

/**
 * An agent did not come back after the last try, and nobody took over its work.
 */
final readonly class AgentGivenUp implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  list<RecordReference>  $records  the work nobody took over
     * @param  list<string>  $toldActorIds  who hears of it
     */
    public function __construct(public string $actorId, public array $records, public array $toldActorIds) {}
}
