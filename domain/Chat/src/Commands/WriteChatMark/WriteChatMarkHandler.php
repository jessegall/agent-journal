<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\WriteChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\DriverRunStore;
use Domain\Chat\Dto\MarkWriteContext;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(WriteChatMarkCommand::class)]
final readonly class WriteChatMarkHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs, private InboxesApi $inboxes) {}

    /**
     * Writes the mark once, or gives back the one written before for the same occurrence; none for a chat that is gone.
     *
     * @param  WriteChatMarkCommand  $command
     * @param  Actor  $actor
     * @return Option<ChatMark>
     */
    public function handle(WriteChatMarkCommand $command, Actor $actor): Option
    {
        foreach ($this->inboxes->findLocked($command->inboxId) as $inbox) {
            $conditions = MarkWriteContext::from([
                'isRunKnown' => $this->runs->isRunOf($command->write->origin),
                'isRunUnstopped' => $this->runs->isUnstoppedRun($command->write->origin),
            ]);

            $mark = ChatMark::recordOnce($actor, $inbox, $conditions, $command->write);

            return new Some($mark);
        }

        return None::create();
    }
}
