<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReactToMessage;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Enums\MessagePurpose;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ReactionRefused;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Support\Emoji;
use Generator;

/**
 * @deprecated
 */
final readonly class ReactToMessageHandler extends ChatCommandHandler
{
    use InteractsWithBus;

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

        $message = $this->chat->forInbox($command->inboxId)->resolve()->getMessage($command->messageId);

        return yield from $this->childResult(new SendMessageCommand(
            $message->inbox_id,
            $emoji,
            $message->number,
            MessagePurpose::Reaction,
        ));
    }
}
