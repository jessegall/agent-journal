<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReactToMessage;

use App\Bus\Child;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Enums\MessagePurpose;
use App\Support\Data\RecordIdentity;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ReactionRefused;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Emoji;
use Generator;

final readonly class ReactToMessageHandler extends ChatCommandHandler
{
    /**
     * @param  ChatResolver<Chat>  $chat
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ChatResolver $chat,

    ) {}

    /**
     * @return Generator<int, SendMessageCommand, mixed, RecordIdentity>
     *
     * @throws ReactionRefused
     */
    public function handle(ReactToMessageCommand $command): Generator
    {
        $emoji = $command->emoji;

        if (! Emoji::isOne($emoji)) {
            throw ReactionRefused::notOneEmoji();
        }

        $message = $this->chat->resolve()->getMessage($command->messageId);

        return yield from Child::result(new SendMessageCommand(
            $message->inbox_id,
            $emoji,
            $message->number,
            MessagePurpose::Reaction,
        ));
    }
}
