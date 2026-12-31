<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkAndDockRecord;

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
use Domain\Core\Agents\Contracts\AgentActorType;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Generator;

#[Handles(MarkAndDockRecordCommand::class)]
final readonly class MarkAndDockRecordHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run, private AgentActorType $agents) {}

    /**
     * Creates the record's mark, and offers its card once the mark is committed.
     *
     * @param  MarkAndDockRecordCommand  $command
     * @param  Actor  $actor
     * @param  InboxContract  $inbox
     * @return Generator<int, BusMessage, mixed, ChatMark>
     */
    public function handle(MarkAndDockRecordCommand $command, Actor $actor, InboxContract $inbox): Generator
    {
        $data = CreateChatMarkData::fromDockable($command->dockable);
        $writer = new MarkWriter($actor, $this->agents, $this->run->subject());

        $mark = ChatMark::create($inbox, $writer, None::create(), $data);

        yield new DockRecordWhenReady($command->inboxId, $command->dockable);

        return $mark;
    }
}
