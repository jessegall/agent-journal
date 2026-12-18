<?php

declare(strict_types=1);

namespace Domain\Chat\Scripting;

use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptPage;
use Domain\Chat\Dto\ChatPageInput;
use Domain\Core\Inboxes\InboxesApi;
use Override;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * A chat, which a script opens with REDIRECT Chat.
 */
final readonly class ChatScriptPage implements ScriptPage
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'Chat';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return ChatPageInput::class;
    }

    /**
     * {@inheritDoc}
     *
     * @param  ChatPageInput  $values
     */
    #[Override]
    public function addressFor(object $values): Option
    {
        return $this->inboxes->find($values->inboxId)->map(static fn (InboxResource $inbox): string => route('chats.show', $inbox->id));
    }
}
