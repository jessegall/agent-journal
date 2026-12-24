<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessAddress;
use Domain\Core\Agents\InboxSubject;
use Override;

/**
 * Opens a process beside the chat its run worked in.
 */
final readonly class ChatProcessAddress implements ProcessAddress
{
    #[Override]
    public function addressOf(string $subject, string $processId): Option
    {
        return InboxSubject::inboxIdOf($subject)->map(CommandCard::addressOf(?, $processId));
    }
}
