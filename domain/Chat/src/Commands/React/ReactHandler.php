<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\React;

use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Enums\MessagePurpose;
use App\Messages\Models\Message;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ReactionRefused;
use Domain\Chat\Support\Emoji;
use Generator;

final readonly class ReactHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, SendMessageCommand, string, string>
     *
     * @throws ReactionRefused
     */
    public function handle(ReactCommand $command): Generator
    {
        if (! Emoji::isOne($command->emoji)) {
            throw ReactionRefused::notOneEmoji();
        }

        $message = Message::query()->findOrFail($command->messageId);

        return yield new SendMessageCommand(
            $message->inbox_id,
            $command->emoji,
            $message->number,
            MessagePurpose::Reaction,
        );
    }
}
