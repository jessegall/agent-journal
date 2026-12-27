<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UnarchiveInbox;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Takes the inbox out of the archive, back to the active ones.
 *
 * @extends InboxCommand<InboxResource>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Use)]
final readonly class UnarchiveInboxCommand extends InboxCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
