<?php

declare(strict_types=1);

namespace Domain\Scripts\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Scripts\Contracts\ScriptPage;
use Domain\Scripts\Dto\ChatPageInput;
use Override;

/**
 * A chat, which a script opens with REDIRECT Chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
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
    public static function domain(): string
    {
        return ChatDomain::class;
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
        return $this->inboxes->find($values->inboxId)->map(static fn (InboxContract $inbox): string => route('chats.show', $inbox->id));
    }
}
