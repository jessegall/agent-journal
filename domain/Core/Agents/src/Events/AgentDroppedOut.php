<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Enums\DropOutReason;

/**
 * An agent dropped out in the middle of work and is to be started again.
 */
final readonly class AgentDroppedOut implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  list<RecordReference>  $records  the work it dropped out of
     * @param  DropOutReason  $reason
     */
    public function __construct(public string $actorId, public array $records, public DropOutReason $reason) {}
}
