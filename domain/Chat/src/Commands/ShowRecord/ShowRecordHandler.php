<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ShowRecord;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Sessions\CurrentRun;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Dto\MarkWriter;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Models\Inbox;
use Generator;
use PhpOption\None;

#[Handles(ShowRecordCommand::class)]
final readonly class ShowRecordHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Creates the record's mark, and offers its card once the mark is committed.
     *
     * @param  ShowRecordCommand  $command
     * @param  Actor  $actor
     * @param  Inbox  $inbox
     * @return Generator<int, BusMessage, mixed, ChatMark>
     */
    public function handle(ShowRecordCommand $command, Actor $actor, Inbox $inbox): Generator
    {
        $data = CreateChatMarkData::from($command->dockable);
        $writer = MarkWriter::from(['isMember' => $inbox->hasMember($actor), 'runSubject' => $this->run->subject()]);

        $mark = ChatMark::create($actor, $inbox, None::create(), $writer, $data);

        yield new DockRecordWhenReady($command->inboxId, $command->dockable, 0);

        return $mark;
    }
}
