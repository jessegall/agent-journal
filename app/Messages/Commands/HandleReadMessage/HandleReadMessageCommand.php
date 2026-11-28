<?php

declare(strict_types=1);

namespace App\Messages\Commands\HandleReadMessage;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\MessagePolicy;
use App\Support\Command;

/**
 * Grants the actor the work of a message it read, beside other participating readers; answers whether the actor holds
 * that grant.
 *
 * @extends Command<bool>
 */
#[Authorize(MessagePolicy::class, AccessType::Read)]
final readonly class HandleReadMessageCommand extends Command
{
    public function __construct(public string $messageId) {}
}
