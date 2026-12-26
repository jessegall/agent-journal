<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Chat\Dto\StartedAgentLogLine;

/**
 * The records of the model its ForRecord names that a child agent works on, for its view beside a chat.
 */
interface StartedAgentWorkSource
{
    /**
     * The ids of the records the actor works or worked on.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function recordIdsOf(string $actorId): array;

    /**
     * What the actor wrote about its work, the newest first.
     *
     * @param  string  $actorId
     * @return list<StartedAgentLogLine>
     */
    public function logOf(string $actorId): array;

    /**
     * The event groups that change the records or what is written about them.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array;
}
