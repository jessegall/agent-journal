<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\Dto\CreateMessageRequestedPayload;
use Override;

/**
 * The moment before a user's message is written, when a script may refuse it with DENY.
 */
final readonly class CreateMessageRequestedTrigger implements ScriptTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'CreateMessageRequested';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function domain(): string
    {
        return InboxesDomain::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return CreateMessageCommand::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return ['User'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return CreateMessageRequestedPayload::class;
    }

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
