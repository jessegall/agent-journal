<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Makes an inbox with its first members.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class CreateInboxCommand extends InboxCommand
{
    /**
     * @param  CreateInboxData  $data
     * @param  list<string>  $memberIds  the ids of the actors in the inbox from the start
     */
    public function __construct(
        public CreateInboxData $data,
        #[Target(Actor::class)]
        public array $memberIds = [],
    ) {}
}
