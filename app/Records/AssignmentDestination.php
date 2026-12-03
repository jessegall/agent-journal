<?php

declare(strict_types=1);

namespace App\Records;

use App\Actors\Contracts\Actor;
use App\Actors\Contracts\ActorInboxQuery;
use App\Assignments\Contracts\Assignee;
use App\Inboxes\Contracts\LabelledInbox;
use App\Records\Contracts\AssignmentDestination as AssignmentDestinationContract;
use Closure;

final readonly class AssignmentDestination implements AssignmentDestinationContract
{
    /**
     * @param  Closure(): LabelledInbox  $readInbox
     */
    private function __construct(private Assignee $holder, private Closure $readInbox) {}

    public static function direct(Assignee $holder, Actor $actor, ActorInboxQuery $inboxes): self
    {
        return new self($holder, fn () => $inboxes->preferredFor($actor));
    }

    public static function resolved(Assignee $holder, LabelledInbox $inbox): self
    {
        return new self($holder, fn () => $inbox);
    }

    public function assignee(): Assignee
    {
        return $this->holder;
    }

    public function inbox(): LabelledInbox
    {
        return ($this->readInbox)();
    }
}
