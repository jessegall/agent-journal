<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Data\AgentAccessLineData;

/**
 * Names what the agents of a chat work with there, such as an account at a service, for who shares that chat.
 */
interface AgentAccessSource
{
    /**
     * What they work with in the chat, each on a line of its own; empty when there is nothing.
     *
     * @param  string  $chatId
     * @param  Actor  $viewer
     * @return list<AgentAccessLineData>
     */
    public function accessesIn(string $chatId, Actor $viewer): array;
}
