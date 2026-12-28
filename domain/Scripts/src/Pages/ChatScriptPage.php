<?php

declare(strict_types=1);

namespace Domain\Scripts\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\ScriptPage;
use Domain\Scripts\Dto\ChatPageInput;
use Override;

/**
 * A chat, which a script opens with REDIRECT Chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[WordOf(ChatDomain::class, 'Chat', ChatPageInput::class)]
final readonly class ChatScriptPage implements ScriptPage
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     *
     * @param  ChatPageInput  $values
     */
    #[Override]
    public function addressFor(object $values): Option
    {
        return $this->inboxes->findById($values->inboxId)->map(
            static fn (InboxContract $inbox): string => route('chats.show', $inbox->id, absolute: false),
        );
    }
}
