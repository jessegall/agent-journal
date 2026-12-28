<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\ToolRefused;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Support\ChatMarkSender;
use Domain\Chat\Support\ToolMarkRegistry;
use Domain\Core\Agents\InboxSubject;

/**
 * Writes a refused step in the chat of the run for a refused tool whose request shows no line of its own, such as saving
 * a memory, so the refusal is not lost.
 */
#[DisplayOnly]
final readonly class MarkToolRefusal
{
    public function __construct(
        private ChatMarkSender $marks,
        private ToolMarkRegistry $toolMarks,
        private DriverRunStore $runs,
    ) {}

    /**
     * Writes the refusal line when the tool's line shows at another moment than its request.
     */
    public function handle(ToolRefused $refused): void
    {
        $isSuppressed = $this->toolMarks->markNamed($refused->toolName)->filterNot(self::isRequest(...))->isDefined();

        if (! $isSuppressed) {
            return;
        }

        $inboxId = InboxSubject::inboxIdOf($refused->origin->subject);

        foreach ($inboxId as $id) {
            $toolName = JournalTool::hookNameOf($refused->toolName);
            $data = CreateChatMarkData::refusalOf($toolName);
            $runId = new Some($refused->origin->runId);
            $toolCallId = $this->requestOf($refused->origin, $toolName);

            $this->marks->send(new CreateChatMarkCommand($id, $data, $runId, $toolCallId));
        }
    }

    /**
     * The id of the run's newest request of the tool; none when it is not among its last.
     *
     * @param  RunOrigin  $origin
     * @param  string  $toolName
     * @return Option<string>
     */
    private function requestOf(RunOrigin $origin, string $toolName): Option
    {
        $calls = $this->runs->toolCallsOf(DriverRunFilters::ofOrigin($origin), ToolType::cases());
        $request = array_find($calls, static fn (DriverRunToolCall $call): bool => $call->toolName() === $toolName);

        return Option::fromValue($request)
            ->map(static fn (DriverRunToolCall $call): string => $call->request->id);
    }

    /**
     * Whether the action's line shows at its request.
     */
    private static function isRequest(ToolMark $action): bool
    {
        return $action->step()->is(MarkStep::Request);
    }
}
