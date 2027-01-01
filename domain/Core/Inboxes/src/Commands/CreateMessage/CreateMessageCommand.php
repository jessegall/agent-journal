<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateMessage;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Enums\MessageGuarding;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\MessageResource;

/**
 * Writes a message in an inbox, as the actor the command names.
 *
 * @extends MessageCommand<MessageResource>
 */
final readonly class CreateMessageCommand extends MessageCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  CreateMessageData  $data
     * @param  int  $sendRevision  which version of the message under its key this is
     * @param  bool  $isGrowing  whether its writer was still writing it, so a longer version is no change
     * @param  MessageGuarding  $guarding  how a refusal of a guard is handled
     * @param  bool  $isNarration  whether its writer wrote it on the way, to nobody
     * @param  list<string>  $workSubjects  what whoever it is written for worked for
     * @param  bool  $isFromPage  whether a person typed it on a page of the journal
     * @param  list<string>  $seenIds  what the page showed the writer of one typed there
     * @param  list<string>  $turnIds  the messages the turn that wrote it took
     * @param  Option<string>  $repliesToMessageId  the message it answers; none for a message that answers none
     * @param  Option<CarbonInterface>  $writtenAt  when it was written, for a text that reaches the journal later; none for now
     * @param  Option<string>  $sendKey  the name the writer's browser gave it, the same each time it sends it; written once
     *                                   under that name, and changed only by a newer version; none for a message without one
     * @param  Option<string>  $deliveryRequestId  the driver hook that requested delivery through the journal tool
     * @param  Option<string>  $bulkId  the same for each message of one that goes to several agents; none for one alone
     * @param  Option<string>  $writtenForActorId  the agent whose message started the turn the message opens
     * @param  Option<string>  $deliveryCallId  the driver's id of that tool call, while its hook is not recorded yet
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateMessageData $data,
        public int $sendRevision = 0,
        public bool $isGrowing = false,
        public MessageGuarding $guarding = MessageGuarding::Noticed,
        public bool $isNarration = false,
        public array $workSubjects = [],
        public bool $isFromPage = false,
        public array $seenIds = [],
        public array $turnIds = [],
        #[Child(Message::class)]
        public Option $repliesToMessageId = new None(),
        public Option $writtenAt = new None(),
        public Option $sendKey = new None(),
        public Option $deliveryRequestId = new None(),
        public Option $bulkId = new None(),
        public Option $writtenForActorId = new None(),
        public Option $deliveryCallId = new None(),
    ) {}
}
