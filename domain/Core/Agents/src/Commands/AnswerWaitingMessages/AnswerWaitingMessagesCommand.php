<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\AnswerWaitingMessages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Lets the agents of a chat answer what waits for them there, such as messages that came too often from another journal.
 *
 * @extends Command<null>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Update)]
final readonly class AnswerWaitingMessagesCommand extends Command
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
