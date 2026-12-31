<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;

/**
 * An agent that dropped out ended a turn well again.
 */
final readonly class AgentCameBack implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  list<RecordReference>  $records
     */
    public function __construct(public string $actorId, public array $records) {}
}
