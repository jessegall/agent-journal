<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RecordActivityMark;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * @deprecated
 */
#[Atomic]
final readonly class RecordActivityMarkHandler extends ChatCommandHandler
{
    /**
     * The most chats of an agent one mark is shown in.
     */
    private const int CHAT_LIMIT = 20;

    /**
     * @param  ChatResolver<Collection<int, Chat>>  $chats
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private ChatResolver $chats,

    ) {}

    /**
     * Keeps the mark and shows it as an event line in each chat the agent takes part in; answers the mark.
     *
     * @return Generator<int, CreateChatMessageCommand, mixed, void>
     */
    public function handle(RecordActivityMarkCommand $command): Generator
    {
        foreach ($this->chats->attachedTo($command->agent)->conversations()->oldestUpTo(self::CHAT_LIMIT)->resolve() as $chat) {
            $mark = $chat->createActivityMark($command->agent, $command->type, $command->subject);

            yield CreateChatMessageCommand::of($chat->id, $mark, ChatMessageType::Event);
        }
    }
}
