<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RenameChat;

use App\Inboxes\Contracts\InboxEligibility;
use App\Messages\Enums\InboxPermission;
use App\Messages\Exceptions\InboxUnavailable;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;

// ----------[ Resolver Scopes ]----------

#[Scoped(Chat::class, [new PredicateScope('conversations'), new PredicateScope('attachedTo', new Bind('actor'))])]

/**
 * Renames a chat the caller is a member of and may manage.
 */
final readonly class RenameChatHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('inbox')]
        private ChatResolver $chat,

        // ----------[ Dependencies ]----------

        private InboxEligibility $eligibility,

    ) {}

    /**
     * @throws InboxUnavailable
     */
    public function handle(RenameChatCommand $command): void
    {
        $chat = $this->chat->resolve();

        if (! $this->eligibility->holds($command->actor(), InboxPermission::EditMembers)) {
            throw InboxUnavailable::forId($chat->id);
        }

        $chat->inbox->rename($command->name);
    }
}
