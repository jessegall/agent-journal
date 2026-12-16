<?php

declare(strict_types=1);

namespace Domain\Chat\Scripting;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Scripting\Contracts\ScriptPage;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Override;
use PhpOption\Option;
use Domain\Chat\Dto\ChatPageInput;

/**
 * A chat, which a script opens with REDIRECT Chat for a user who is in it.
 */
final readonly class ChatScriptPage implements ScriptPage
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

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
    public function addressFor(object $values, string $actorId): Option
    {
        $inboxId = $values->inboxId;
        $actor = $this->actors->findActor($actorId);
        $shown = $actor->flatMap(fn (Actor $found): Option => $this->inboxes->shownInboxOf($found, $inboxId));

        return $shown->map(static fn (Inbox $inbox): string => route('chats.show', $inbox->id));
    }
}
