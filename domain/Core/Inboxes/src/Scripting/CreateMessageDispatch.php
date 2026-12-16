<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Scripting;

use App\Engine\Bus\Command;
use App\Engine\Scripting\Contracts\ScriptCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Dto\CreateMessageInput;
use Override;
use PhpOption\None;

/**
 * A script writes a message in a chat, as the actor it runs for.
 */
final readonly class CreateMessageDispatch implements ScriptCommand
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'CreateMessage';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return CreateMessageInput::class;
    }

    /**
     * {@inheritDoc}
     *
     * @param  CreateMessageInput  $values
     */
    #[Override]
    public function commandFor(object $values): Command
    {
        $data = CreateMessageData::from(['body' => $values->body]);

        return new CreateMessageCommand($values->inboxId, $data, None::create());
    }
}
