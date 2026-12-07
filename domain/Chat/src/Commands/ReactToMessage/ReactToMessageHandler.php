<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReactToMessage;

use App\Bus\Child;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Enums\MessagePurpose;
use App\Messages\Models\Message;
use App\Resolvers\Messages\MessageResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ReactionRefused;
use Domain\Chat\Support\Emoji;
use Generator;

final readonly class ReactToMessageHandler extends ChatCommandHandler
{
    /**
     * @param  MessageResolver<Message>  $message
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private MessageResolver $message,

    ) {}

    /**
     * @return Generator<int, SendMessageCommand, mixed, RecordIdentity>
     *
     * @throws ReactionRefused
     */
    public function handle(ReactToMessageCommand $command): Generator
    {
        if (! Emoji::isOne($command->emoji)) {
            throw ReactionRefused::notOneEmoji();
        }

        $message = $this->message->resolve();

        return yield from Child::result(new SendMessageCommand(
            $message->inbox_id,
            $command->emoji,
            $message->number,
            MessagePurpose::Reaction,
        ));
    }
}
