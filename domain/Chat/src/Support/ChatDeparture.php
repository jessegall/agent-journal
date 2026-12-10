<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Deprecated\Actors\ActorReference;
use App\Inboxes\Contracts\DepartingInboxSource;
use Domain\Chat\Commands\LeaveDepartingChats\LeaveDepartingChatsCommand;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An actor that may no longer take part leaves every chat it is attached to, through Chat's own command.
 *
 * @deprecated
 */
final readonly class ChatDeparture implements DepartingInboxSource
{
    public function departureOf(ActorReference $actor): Option
    {
        return Some::create(new LeaveDepartingChatsCommand($actor));
    }
}
