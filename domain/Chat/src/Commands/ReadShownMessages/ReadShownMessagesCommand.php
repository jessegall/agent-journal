<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReadShownMessages;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Messages\Policies\MessagePolicy;
use Domain\Chat\ChatCommand;

/**
 * The viewer read the messages a page showed it: each is recorded as read, once, in one action.
 *
 * @extends ChatCommand<null>
 */
#[Authorize(MessagePolicy::class, AccessType::Read)]
final readonly class ReadShownMessagesCommand extends ChatCommand
{
    /**
     * @param  list<string>  $messageIds
     */
    public function __construct(public array $messageIds) {}
}
