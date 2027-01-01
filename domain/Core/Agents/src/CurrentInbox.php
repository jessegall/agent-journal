<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Contracts\UserChats;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The inbox the acting agent works in now, known from the run behind the request, also in a job that request queued.
 */
#[Scoped]
final readonly class CurrentInbox implements Contracts\CurrentInbox
{
    public function __construct(private CurrentRun $run, private UserChats $chats) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function id(): Option
    {
        return $this->run->subject()->flatMap(InboxSubject::inboxIdOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownId(): Option
    {
        return $this->run->origin()
            ->flatMap(fn (RunOrigin $run): Option => $this->chats->shownFor($run->actorId, $this->id()));
    }
}
