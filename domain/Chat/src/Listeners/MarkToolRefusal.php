<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Mcp\Events\ToolRefused;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\ToolMarkRegistry;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Writes Request refused in the chat of the run for a refused tool whose request shows no line of its own, such as
 * saving a memory, so the refusal is not lost.
 */
final readonly class MarkToolRefusal implements DisplayOnly
{
    public function __construct(
        private CommandBus $commands,
        private ToolMarkRegistry $toolMarks,
        private InboxesApi $inboxes,
    ) {}

    /**
     * Writes the refusal line when the tool's line shows at another moment than its request.
     */
    public function handle(ToolRefused $refused): void
    {
        $isSuppressed = $this->toolMarks->markNamed($refused->toolName)->filterNot(self::isRequest(...))->isDefined();
        $chat = InboxSubject::inboxIdOf($refused->origin->subject)->filter($this->inboxes->exists(...));

        foreach ($chat->filter(static fn (): bool => $isSuppressed) as $inboxId) {
            $data = CreateChatMarkData::refusalOf($refused->toolName);

            $this->commands->dispatch(new CreateChatMarkCommand($inboxId, $data));
        }
    }

    /**
     * Whether the action's line shows at its request.
     */
    private static function isRequest(ToolMark $action): bool
    {
        return $action->step()->is(MarkStep::Request);
    }
}
