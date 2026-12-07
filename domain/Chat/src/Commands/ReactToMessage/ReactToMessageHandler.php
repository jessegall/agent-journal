<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReactToMessage;

use App\Bus\Child;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Enums\MessagePurpose;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\MessageScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Exceptions\ReactionRefused;
use Domain\Chat\Support\Emoji;
use Generator;

final readonly class ReactToMessageHandler extends ChatCommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(Inbox::class, new MessageScope())]
        private InboxResolver $inbox,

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

        $message = $this->inbox->resolve()->messages()->findOrFail($command->messageId);

        return yield from Child::result(new SendMessageCommand(
            $message->inbox_id,
            $emoji,
            $message->number,
            MessagePurpose::Reaction,
        ));
    }
}
