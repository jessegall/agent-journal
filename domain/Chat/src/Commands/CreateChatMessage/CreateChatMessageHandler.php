<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMessage;

use App\Messages\Exceptions\InboxUnavailable;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\ServerClock;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\ChatMessage;
use Domain\Chat\Resolvers\ChatMessageResolver;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(ChatMessage::class, new PredicateScope('forSourceKey', new Bind('source.type'), new Bind('source.id')))]

/**
 * Records a record in the inbox's chat once: the entry it has already is answered, and a new one goes after the
 * inbox's latest entry. A record that already shows in another inbox is refused.
 */
final readonly class CreateChatMessageHandler extends ChatCommandHandler
{
    /**
     * @param  ChatMessageResolver<Option<ChatMessage>>  $message
     * @param  ChatMessageResolver<Option<ChatMessage>>  $latestMessage
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ChatMessageResolver $message,

        #[Optional, Lock, Scoped([new PredicateScope('newestInInbox', new Bind('inboxId'))])]
        private ChatMessageResolver $latestMessage,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,

    ) {}

    /**
     * @throws InboxUnavailable
     */
    public function handle(CreateChatMessageCommand $command): string
    {
        $recorded = $this->message->resolve();

        if ($recorded->isDefined()) {
            $recorded->get()->assertInInbox($command->inboxId);

            return $recorded->get()->id;
        }

        return ChatMessage::create($command, $this->clock->now(), $this->latestMessage->resolve())->id;
    }
}
