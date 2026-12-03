<?php

declare(strict_types=1);

namespace App\Messages\Commands\HandleMessageRead;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Messages\Policies\MessagePolicy;
use App\Support\Command;

/**
 * Grants the actor the work of a message it read, beside other participating readers; answers whether the actor holds
 * that grant.
 *
 * @extends Command<bool>
 */
#[Authorize(MessagePolicy::class, AccessType::Read)]
final readonly class HandleMessageReadCommand extends Command
{
    public function __construct(public string $messageId) {}
}
