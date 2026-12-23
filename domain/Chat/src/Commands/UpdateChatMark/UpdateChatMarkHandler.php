<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\UpdateChatMark;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Jobs\ShowChatStep;
use Domain\Chat\Models\ChatMark;
use Generator;

#[Handles(UpdateChatMarkCommand::class)]
final readonly class UpdateChatMarkHandler extends CommandHandler
{
    /**
     * Gives the mark the detail, and sends the line of a step to the open pages.
     *
     * @param  ChatMark  $mark
     * @param  UpdateChatMarkData  $data
     * @return Generator<int, BusMessage, mixed, ChatMark>
     */
    public function handle(ChatMark $mark, UpdateChatMarkData $data): Generator
    {
        $mark->updateWith($data);

        if ($mark->isStep()) {
            yield new ShowChatStep($mark->inbox_id, $mark->id, $mark->actor_id);
        }

        return $mark;
    }
}
