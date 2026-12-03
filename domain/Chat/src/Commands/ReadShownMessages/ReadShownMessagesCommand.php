<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReadShownMessages;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Messages\Policies\MessagePolicy;

/**
 * The viewer read the messages a page showed it: each is recorded as read, once, in one action.
 *
 * @extends Command<null>
 */
#[Authorize(MessagePolicy::class, AccessType::Read)]
final readonly class ReadShownMessagesCommand extends Command
{
    /**
     * @param  list<string>  $messageIds
     */
    public function __construct(public array $messageIds) {}
}
