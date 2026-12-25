<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\ToolRefusalRecorded;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Enums\MarkDetailType;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ToolLabelReader;

/**
 * Writes Failed on the line of a request that a tool of the journal refused, also when the driver never tells how the tool
 * ended.
 */
#[DisplayOnly]
final readonly class MarkFailedRequest
{
    public function __construct(private CommandBus $commands, private ToolLabelReader $labels) {}

    /**
     * Gives the line of the request the word; nothing for a request without a line.
     */
    public function handle(ToolRefusalRecorded $recorded): void
    {
        $data = UpdateChatMarkData::new(MarkDetailType::Failure->value, $this->labels->failedWord());

        foreach (ChatMark::query()->forToolCall($recorded->requestId)->option() as $mark) {
            $this->commands->dispatch(new UpdateChatMarkCommand($mark->id, $data));
        }
    }
}
