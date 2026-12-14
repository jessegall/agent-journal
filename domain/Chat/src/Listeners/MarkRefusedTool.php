<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\HookCallRefused;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Models\ChatMark;
use PhpOption\Option;

/**
 * Shows on the mark of a tool call that the journal refused it, and why.
 */
final readonly class MarkRefusedTool
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Gives the mark of the refused call its reason; a refused stop has no mark.
     */
    public function handle(HookCallRefused $refused): void
    {
        $mark = $refused->toolUseId->flatMap(self::markOfToolCall(...));
        $data = UpdateChatMarkData::from(['label' => __('chat.mark.refusal_label'), 'value' => $refused->reason]);

        foreach ($mark as $found) {
            $this->commands->dispatch(new UpdateChatMarkCommand($found->id, $data));
        }
    }

    /**
     * The mark drawn for a tool call; none when none was drawn.
     *
     * @param  string  $toolCallId
     * @return Option<ChatMark>
     */
    private static function markOfToolCall(string $toolCallId): Option
    {
        return ChatMark::query()->ofToolCall($toolCallId)->option();
    }
}
