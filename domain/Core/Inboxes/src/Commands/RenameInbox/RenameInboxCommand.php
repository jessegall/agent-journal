<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\RenameInbox;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Gives an inbox another name, unless it got one since the name it was thought up for.
 *
 * @extends InboxCommand<InboxResource>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Update)]
final readonly class RenameInboxCommand extends InboxCommand
{
    /**
     * @param  string  $inboxId
     * @param  RenameInboxData  $data
     * @param  Option<int>  $expectedRevision  that of the name it was thought up for; none for a name a user gives
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public RenameInboxData $data,
        public Option $expectedRevision = new None(),
    ) {}
}
