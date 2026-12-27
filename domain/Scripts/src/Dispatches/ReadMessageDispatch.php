<?php

declare(strict_types=1);

namespace Domain\Scripts\Dispatches;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\DispatchableCommand;
use Domain\Scripts\Dto\ReadMessageInput;
use Override;

/**
 * A script marks a message read, as the actor it runs for.
 */
#[WordOf(InboxesDomain::class, 'ReadMessage', ReadMessageInput::class)]
final readonly class ReadMessageDispatch implements DispatchableCommand
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     *
     * @param  ReadMessageInput  $values
     */
    #[Override]
    public function run(object $values): void
    {
        foreach ($this->inboxes->findMessageById($values->messageId) as $message) {
            $this->inboxes->read([$message->inboxId], [$message->id => $message->version]);
        }
    }
}
