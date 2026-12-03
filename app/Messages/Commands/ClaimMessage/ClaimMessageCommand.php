<?php

declare(strict_types=1);

namespace App\Messages\Commands\ClaimMessage;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Messages\Policies\MessagePolicy;
use App\Support\Command;

/**
 * Claims a message the actor read for the actor alone; answers whether the actor holds the claim.
 *
 * @extends Command<bool>
 */
#[Authorize(MessagePolicy::class, AccessType::Read)]
final readonly class ClaimMessageCommand extends Command
{
    public function __construct(public string $messageId) {}
}
