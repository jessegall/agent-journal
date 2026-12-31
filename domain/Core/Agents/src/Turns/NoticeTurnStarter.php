<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use Domain\Core\Agents\Contracts\NoticeTurns;
use Domain\Core\Agents\Dto\TextNotice;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Illuminate\Contracts\Bus\Dispatcher;
use Override;

/**
 * Puts a notice for an agent in the line of notices.
 */
final readonly class NoticeTurnStarter implements NoticeTurns
{
    public function __construct(private Dispatcher $jobs) {}

    #[Override]
    public function start(TextNotice $notice): void
    {
        $this->jobs->dispatch(new DeliverNotice($notice->agentActorId, $notice->inboxId, $notice->notice, $notice->writers));
    }
}
