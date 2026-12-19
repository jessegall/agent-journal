<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\WriteChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Chat\Dto\MarkWriteContext;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;

#[Handles(WriteChatMarkCommand::class)]
final readonly class WriteChatMarkHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * Writes the mark once, or gives back the one written before for the same occurrence; none for a chat that is gone.
     *
     * @param  WriteChatMarkCommand  $command
     * @param  Actor  $actor
     * @param  Option<InboxContract>  $inbox
     * @return Option<ChatMark>
     */
    public function handle(WriteChatMarkCommand $command, Actor $actor, Option $inbox = new None()): Option
    {
        foreach ($inbox as $chat) {
            $conditions = new MarkWriteContext(
                $this->runs->isRunOf($command->write->origin),
                $this->runs->isUnstoppedRun($command->write->origin),
            );

            $mark = ChatMark::recordOnce($actor, $chat, $conditions, $command->write);

            return new Some($mark);
        }

        return None::create();
    }
}
