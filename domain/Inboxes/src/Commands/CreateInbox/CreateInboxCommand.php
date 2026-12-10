<?php

declare(strict_types=1);

namespace Domain\Inboxes\Commands\CreateInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Inboxes\Commands\InboxCommand;
use Domain\Inboxes\Data\CreateInboxData;

/**
 * Makes an inbox with its first members.
 */
final readonly class CreateInboxCommand extends InboxCommand
{
    /**
     * @param  list<string>  $memberIds  the ids of the actors in the inbox from the start
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public CreateInboxData $data,
        #[Target(Actor::class)]
        public array $memberIds = [],
    ) {}
}
