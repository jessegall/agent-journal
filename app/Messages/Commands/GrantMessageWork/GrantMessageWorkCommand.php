<?php

declare(strict_types=1);

namespace App\Messages\Commands\GrantMessageWork;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Inboxes\Policies\InboxPolicy;
use App\Messages\MessageCommand;

/**
 * Grants the actor the work of a message it read, beside other participating readers; answers whether the actor holds
 * that grant.
 *
 * @extends MessageCommand<bool>
 */
#[Authorize(InboxPolicy::class, AccessType::ReadMessages)]
final readonly class GrantMessageWorkCommand extends MessageCommand
{
    public function __construct(public string $inboxId, public string $messageId) {}
}
