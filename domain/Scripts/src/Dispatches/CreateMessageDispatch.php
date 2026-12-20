<?php

declare(strict_types=1);

namespace Domain\Scripts\Dispatches;

use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptCommand;
use Domain\Scripts\Dto\CreateMessageInput;
use Override;

/**
 * A script writes a message in a chat, as the actor it runs for.
 */
#[WordOf(InboxesDomain::class, 'CreateMessage', CreateMessageInput::class)]
final readonly class CreateMessageDispatch implements ScriptCommand
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     *
     * @param  CreateMessageInput  $values
     */
    #[Override]
    public function run(object $values): void
    {
        $this->inboxes->send($values->inboxId, $values->body);
    }
}
