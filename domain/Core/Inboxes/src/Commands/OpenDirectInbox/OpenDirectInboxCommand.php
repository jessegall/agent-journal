<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\OpenDirectInbox;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Gives the inbox only these two actors share, making it when there is none; two at once make one.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class OpenDirectInboxCommand extends InboxCommand
{
    /**
     * @param  CreateInboxData  $data
     * @param  list<string>  $memberIds
     */
    public function __construct(
        public CreateInboxData $data,
        #[Target(Actor::class)]
        public array $memberIds,
    ) {}
}
