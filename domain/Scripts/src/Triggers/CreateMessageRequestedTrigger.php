<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Scripts\Attributes\ScriptBinding;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\Dto\CreateMessageRequestedPayload;
use Override;

/**
 * The moment before a user's message is written, when a script may refuse it with DENY.
 */
#[ScriptBinding('message.create_requested', 'User')]
#[WordOf(InboxesDomain::class, 'CreateMessageRequested', CreateMessageRequestedPayload::class)]
final readonly class CreateMessageRequestedTrigger implements ScriptTrigger
{
    /**
     * {@inheritDoc}
     *
     * @param  CreateMessageCommand  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return new Some(new CreateMessageRequestedPayload($occurrence->inboxId, $occurrence->data->body));
    }
}
