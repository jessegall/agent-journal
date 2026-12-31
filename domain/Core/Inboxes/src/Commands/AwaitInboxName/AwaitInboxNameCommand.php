<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\AwaitInboxName;

use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Support\Carbon;

/**
 * Records that another name is being made for the inbox, until the time at which that is given up.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class AwaitInboxNameCommand extends InboxCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public Carbon $until,
    ) {}
}
