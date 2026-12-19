<?php

declare(strict_types=1);

namespace Domain\Scripts\Dispatches;

use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Scripts\Contracts\ScriptCommand;
use Domain\Scripts\Dto\ReadMessageInput;
use Override;

/**
 * A script marks a message read, as the actor it runs for.
 */
final readonly class ReadMessageDispatch implements ScriptCommand
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'ReadMessage';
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
    public function values(): string
    {
        return ReadMessageInput::class;
    }

    /**
     * {@inheritDoc}
     *
     * @param  ReadMessageInput  $values
     */
    #[Override]
    public function run(object $values): void
    {
        foreach ($this->inboxes->findMessage($values->messageId) as $message) {
            $this->inboxes->readMessages($message->inboxId, [$message->id]);
        }
    }
}
