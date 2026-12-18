<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\PresentMessages;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\MessageResource;

/**
 * Records that the agent was shown these messages of the inbox in its run's turn, as a read of each; a message that
 * is gone by now is left out.
 *
 * @extends MessageCommand<list<MessageResource>>
 */
final readonly class PresentMessagesCommand extends MessageCommand implements AuthenticatedCommand, InternalCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @param  RunOrigin  $origin
     * @param  string  $turnId
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public array $messageIds,
        public RunOrigin $origin,
        public string $turnId,
    ) {}
}
