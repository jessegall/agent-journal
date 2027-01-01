<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\TurnCompactionMark;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Jobs\ShowChatStep;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ToolMarkRegistry;
use Generator;

#[Handles(TurnCompactionMarkCommand::class)]
final readonly class TurnCompactionMarkHandler extends CommandHandler
{
    public function __construct(private ToolMarkRegistry $toolMarks) {}

    /**
     * Gives the line the words and the icon of the stage, and sends it to the pages that show it.
     *
     * @param  TurnCompactionMarkCommand  $command
     * @param  ChatMark  $mark
     * @return Generator<int, ShowChatStep, mixed, ChatMark>
     */
    public function handle(TurnCompactionMarkCommand $command, ChatMark $mark): Generator
    {
        $stage = $this->toolMarks->markWithKey($command->markKey)->get();

        $mark->turnInto($stage->key(), $stage->preview());

        yield new ShowChatStep($mark->inbox_id, $mark->id, $mark->actor_id);

        return $mark;
    }
}
