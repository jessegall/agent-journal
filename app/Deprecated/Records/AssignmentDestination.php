<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use App\Deprecated\Assignments\Contracts\Assignee;
use App\Inboxes\Contracts\LabelledInbox;
use App\Deprecated\Records\Contracts\AssignmentDestination as AssignmentDestinationContract;
use Closure;

/**
 * @deprecated
 */
final readonly class AssignmentDestination implements AssignmentDestinationContract
{
    /**
     * @param  Closure(): LabelledInbox  $readInbox
     */
    private function __construct(private Assignee $holder, private Closure $readInbox) {}

    /**
     * A destination whose inbox is read only when it is asked for.
     *
     * @param  Closure(): LabelledInbox  $readInbox
     */
    public static function direct(Assignee $holder, Closure $readInbox): self
    {
        return new self($holder, $readInbox);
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
