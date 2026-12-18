<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Options\Option;
use App\Engine\Sessions\CurrentRun;

/**
 * The inbox the acting agent works in now, known from the run behind the request, also in a job that request queued.
 */
final readonly class CurrentInbox
{
    public function __construct(private CurrentRun $run) {}

    /**
     * The id of the inbox; none for a user, and for an agent whose run is about something else.
     *
     * @return Option<string>
     */
    public function id(): Option
    {
        return $this->run->subject()->flatMap(InboxSubject::inboxIdOf(...));
    }
}
