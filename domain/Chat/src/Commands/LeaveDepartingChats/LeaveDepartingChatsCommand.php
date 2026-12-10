<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\LeaveDepartingChats;

use App\Deprecated\Actors\ActorReference;
use Domain\Chat\ChatCommand;

/**
 * An actor whose right to take part ended leaves every chat it is attached to; only the ending of its participation
 * in inboxes runs it.
 *
 * @extends ChatCommand<null>
 *
 * @deprecated
 */
final readonly class LeaveDepartingChatsCommand extends ChatCommand
{
    public function __construct(public ActorReference $departingActor) {}
}
