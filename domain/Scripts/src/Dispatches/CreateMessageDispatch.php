<?php

declare(strict_types=1);

namespace Domain\Scripts\Dispatches;

use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\UserActorType;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\DispatchableCommand;
use Domain\Scripts\Dto\CreateMessageInput;
use Override;

/**
 * A script writes a message in a chat its actor may write in: as the agent it runs for, or as the journal for a user, so
 * no words a user never wrote count as theirs.
 */
#[WordOf(InboxesDomain::class, 'CreateMessage', CreateMessageInput::class)]
final readonly class CreateMessageDispatch implements DispatchableCommand
{
    public function __construct(private InboxesApi $inboxes, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     *
     * @param  CreateMessageInput  $values
     */
    #[Override]
    public function run(object $values): void
    {
        if ($this->isUserIn($values->inboxId)) {
            $this->current->actingAsJournal(fn (): MessageHeader => $this->send($values));

            return;
        }

        $this->send($values);
    }

    /**
     * Sends the message as the actor currently in effect.
     */
    private function send(CreateMessageInput $values): MessageHeader
    {
        return $this->inboxes->send($values->inboxId, $values->body);
    }

    /**
     * Whether the script runs for a user who may write in the chat.
     */
    private function isUserIn(string $inboxId): bool
    {
        $actor = $this->current->actor();

        return new UserActorType()->includes($actor)
            && $this->inboxes->exists(InboxFilters::writableBy($actor)->only($inboxId));
    }
}
