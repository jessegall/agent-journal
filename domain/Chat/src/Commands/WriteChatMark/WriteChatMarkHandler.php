<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\WriteChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Chat\Dto\MarkWriteContext;
use Domain\Chat\Jobs\ShowChatStep;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Generator;

#[Handles(WriteChatMarkCommand::class)]
final readonly class WriteChatMarkHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * Writes the mark once, or gives back the one written before for the same occurrence; none for a chat that is gone.
     * The line of a step goes to the open pages.
     *
     * @param  WriteChatMarkCommand  $command
     * @param  Actor  $actor
     * @param  Option<InboxContract>  $inbox
     * @return Generator<int, BusMessage, mixed, Option<ChatMark>>
     */
    public function handle(WriteChatMarkCommand $command, Actor $actor, Option $inbox = new None()): Generator
    {
        foreach ($inbox as $chat) {
            $filters = DriverRunFilters::ofOrigin($command->write->origin);
            $isRunKnown = $this->runs->exists($filters);
            $isRunUnstopped = $this->runs->exists($filters->unstopped());
            $conditions = new MarkWriteContext($isRunKnown, $isRunUnstopped);

            $mark = ChatMark::recordOnce($actor, $chat, $conditions, $command->write);

            if ($mark->isStep()) {
                yield new ShowChatStep($mark->inbox_id, $mark->id, $mark->actor_id);
            }

            return new Some($mark);
        }

        return None::create();
    }
}
