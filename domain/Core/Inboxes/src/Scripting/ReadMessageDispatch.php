<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Scripting;

use App\Engine\Bus\Command;
use App\Engine\Scripting\Contracts\ScriptCommand;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Dto\ReadMessageInput;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * A script marks a message read, as the actor it runs for.
 */
final readonly class ReadMessageDispatch implements ScriptCommand
{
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
    public function commandFor(object $values): Command
    {
        $inbox = Inbox::query()->holdingMessage($values->messageId)->firstOrFail();

        return new ReadMessageCommand($inbox->id, $values->messageId);
    }
}
