<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RecordActivityMark;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Models\ActivityMark;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\ChatResolver;
use Domain\Chat\Resolvers\Scopes\AttachedToScope;
use Generator;
use Illuminate\Database\Eloquent\Collection;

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

        #[Resolve(Resolve::COLLECTION)]
        #[Scoped([
            new AttachedToScope(new Bind('agent')),
            new PredicateScope('conversations'),
            new PredicateScope('oldestUpTo', self::CHAT_LIMIT),
        ])]
        private ChatResolver $chats,

    ) {}

    /**
     * Keeps the mark and shows it as an event line in each chat the agent takes part in; answers the mark.
     *
     * @return Generator<int, CreateChatMessageCommand, mixed, ActivityMark>
     */
    public function handle(RecordActivityMarkCommand $command): Generator
    {
        $mark = ActivityMark::create($command->agent, $command->type, $command->subject);

        foreach ($this->chats->resolve() as $chat) {
            yield CreateChatMessageCommand::of($chat->id, $mark, ChatMessageType::Event);
        }

        return $mark;
    }
}
