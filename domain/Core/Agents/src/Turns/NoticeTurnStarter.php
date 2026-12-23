<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use Domain\Core\Agents\Contracts\NoticeTurns;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;

/** Hands a notice to the agent's usual turn queue. */
final readonly class NoticeTurnStarter implements NoticeTurns
{
    public function __construct(private Dispatcher $jobs) {}

    #[Override]
    public function start(string $actorId, string $inboxId, string $text): void
    {
        $this->jobs->dispatch(new ReplyToNotice($actorId, $inboxId, $text));
    }
}
