<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Turns\NoticeTurnStarter;
use Illuminate\Container\Attributes\Bind;

/**
 * Starts an agent's turn in a particular inbox with a journal notice.
 */
#[Bind(NoticeTurnStarter::class)]
interface NoticeTurns
{
    /**
     * Queues the notice for the agent in the named inbox.
     */
    public function start(TextNotice $notice): void;
}
