<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ReadMessages;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Support\Collection;

/**
 * Records the actor as a reader of these messages of the inbox, and of no other.
 *
 * @extends InboxCommand<list<InboxResource>>
 */
final readonly class ReadMessagesCommand extends InboxCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  list<string>  $inboxIds  the inboxes the messages are in
     * @param  array<string, int>  $versions  the version of each message that was shown, by the message's id
     */
    public function __construct(
        #[Target(Inbox::class)]
        public array $inboxIds,
        public array $versions,
    ) {}

    /**
     * The command that records these messages as read, each at the version it has.
     *
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return self
     */
    public static function ofMessages(Collection $messages): self
    {
        $inboxIds = array_unique($messages->pluck('inboxId')->all());

        return new self(array_values($inboxIds), $messages->pluck('version', 'id')->all());
    }
}
