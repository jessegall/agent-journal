<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\React;

use App\Bus\Child;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Enums\MessagePurpose;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ReactionRefused;
use Domain\Chat\Support\Emoji;
use Generator;

final readonly class ReactHandler extends ChatCommandHandler
{
    public function __construct(#[Resolver]
        private MessageResolver $messageResolver) {}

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

        $message = $this->messageResolver->oneById($command->messageId)->resolve();

        return (yield from Child::run(new SendMessageCommand(
            $message->inbox_id,
            $command->emoji,
            $message->number,
            MessagePurpose::Reaction,
        )))->get();
    }
}
