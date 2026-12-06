<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\React;

use App\Bus\Child;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Enums\MessagePurpose;
use App\Messages\Models\Message;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ReactionRefused;
use Domain\Chat\Support\Emoji;
use Generator;

// ----------[ Resolver Scopes ]----------

#[Scoped(Message::class, [
    new IdScope(new EntryValue('command.messageId')),
])]

// ----------[ Class ]----------

final readonly class ReactHandler extends ChatCommandHandler
{
    /**
     * @param  MessageResolver<Message>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private MessageResolver $message,

    ) {}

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

        $message = $this->message->resolve();

        return (yield from Child::run(new SendMessageCommand(
            $message->inbox_id,
            $command->emoji,
            $message->number,
            MessagePurpose::Reaction,
        )))->get();
    }
}
