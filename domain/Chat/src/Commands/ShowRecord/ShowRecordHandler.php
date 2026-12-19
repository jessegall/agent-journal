<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ShowRecord;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Dto\MarkWriter;
use Domain\Chat\Jobs\DockRecordWhenReady;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Generator;

#[Handles(ShowRecordCommand::class)]
final readonly class ShowRecordHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Creates the record's mark, and offers its card once the mark is committed.
     *
     * @param  ShowRecordCommand  $command
     * @param  Actor  $actor
     * @param  InboxContract  $inbox
     * @return Generator<int, BusMessage, mixed, ChatMark>
     */
    public function handle(ShowRecordCommand $command, Actor $actor, InboxContract $inbox): Generator
    {
        $data = CreateChatMarkData::fromDockable($command->dockable);
        $writer = new MarkWriter($this->run->subject());

        $mark = ChatMark::create($actor, $inbox, $writer, None::create(), $data);

        yield new DockRecordWhenReady($command->inboxId, $command->dockable, 0);

        return $mark;
    }
}
