<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\HookCalled;
use App\Enums\Icon;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\SearchMarkReader;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Support\ToolMarkRegistry;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;

/**
 * Draws a mark in the chat a run works for: the tool the agent is using, and done when it stops.
 */
#[DisplayOnly]
final readonly class MarkToolUse
{
    public function __construct(
        private CommandBus $commands,
        private ToolLabelReader $labels,
        private ToolMarkRegistry $toolMarks,
        private InboxesApi $inboxes,
        private DriverRunStore $runs,
        private SearchMarkReader $searches,
    ) {}

    /**
     * Writes one line for a tool an agent requests to use in a chat: in the words of the domain it belongs to when it
     * is a request that shows at its request, or Request refused when the journal refused it; nothing for a stopped
     * run, a stop, a shell call, a tool of a subagent, a skill the driver loads, the start of a subagent, which has a
     * place of its own, or a tool whose line shows at another moment.
     */
    public function handle(HookCalled $call): void
    {
        $isStopped = $call->wasStopped || $call->decision->is(HookDecision::Stop);

        if ($isStopped || $call->isSubagentTool) {
            return;
        }

        foreach ($call->toolName as $toolName) {
            $this->markToolCall($call, $toolName);
        }
    }

    /**
     * Writes the line of the named tool's request, or adds what it answered to the line of its finished request.
     */
    private function markToolCall(HookCalled $call, string $toolName): void
    {
        if ($call->isToolFinish()) {
            $this->addResult($call, $toolName);

            return;
        }

        $chat = InboxSubject::inboxIdOf($call->subject)->filter($this->inboxes->exists(...));
        $isToolRequest = $call->isToolRequest();

        foreach ($chat->filter(static fn (): bool => $isToolRequest) as $inboxId) {
            if ($call->decision->is(HookDecision::Deny)) {
                $this->markRefusal($inboxId, $call, $toolName);
            } elseif ($call->loadedSkill->isEmpty() && ! $call->isSubagentRequest && $this->isShownAtRequest($call, $toolName)) {
                $this->markRequest($inboxId, $call, $toolName);
            }
        }
    }

    /**
     * Whether the tool's line shows at its request: a call that is no shell call, of a tool whose action is a request,
     * or of a tool the journal does not know, which shows as a plain request.
     */
    private function isShownAtRequest(HookCalled $call, string $toolName): bool
    {
        $step = $this->toolMarks->markOf($toolName)->map(self::stepOf(...))->getOrElse(MarkStep::Request);

        return $call->shell->isEmpty() && $step->is(MarkStep::Request);
    }

    /**
     * Writes the line of the request in the words its action gives at display.
     */
    private function markRequest(string $inboxId, HookCalled $call, string $toolName): void
    {
        $icon = $this->toolMarks->markOf($toolName)->map(self::iconOf(...))->getOrElse(Icon::Activity);

        $data = CreateChatMarkData::requestOf(
            $toolName,
            $icon,
            $this->labels->publicDetailOf($toolName, $call->detail),
        );

        $this->commands->dispatch(
            new CreateChatMarkCommand($inboxId, $data, new Some($call->runId), new Some($call->hookId)),
        );
    }

    /**
     * Writes the line of a request the journal refused, with the plain reason only.
     */
    private function markRefusal(string $inboxId, HookCalled $call, string $toolName): void
    {
        $data = CreateChatMarkData::refusalOf($toolName);

        $this->commands->dispatch(
            new CreateChatMarkCommand($inboxId, $data, new Some($call->runId), new Some($call->hookId)),
        );
    }

    /**
     * Gives the line of a finished request what the tool answered, when the tool says that in a few words of its own.
     */
    private function addResult(HookCalled $call, string $toolName): void
    {
        if ($this->searches->recognizes($toolName) && $this->recordSearch($call, $toolName)) {
            return;
        }

        $summary = $call->response->flatMap(
            $this->labels->summaryOf($toolName, ?),
        );

        foreach ($summary as $result) {
            foreach ($this->runs->requestFor($call)->flatMap(self::markOfToolCall(...)) as $mark) {
                $data = UpdateChatMarkData::new(__('chat.listeners.mark_tool_use.result_label'), $result);

                $this->commands->dispatch(new UpdateChatMarkCommand($mark->id, $data));
            }
        }
    }

    /**
     * Gives a finished search its place in the chat when the tool reported results.
     */
    private function recordSearch(HookCalled $call, string $toolName): bool
    {
        $inbox = InboxSubject::inboxIdOf($call->subject)->filter($this->inboxes->exists(...));

        if ($inbox->isEmpty()) {
            return false;
        }

        foreach ($this->runs->requestFor($call) as $requestId) {
            $tool = $this->runs->toolCallOf($call->subject, ToolType::cases(), $requestId);

            foreach ($tool->flatMap($this->searches->read(...)) as $search) {
                $data = CreateChatMarkData::ofSearch($toolName, $search);
                $command = new CreateChatMarkCommand($inbox->get(), $data, new Some($call->runId), new Some($requestId));

                $this->commands->dispatch($command);

                return true;
            }
        }

        return false;
    }

    /**
     * When the action's line shows.
     */
    private static function stepOf(ToolMark $action): MarkStep
    {
        return $action->step();
    }

    /**
     * The icon the action's line shows.
     */
    private static function iconOf(ToolMark $action): Icon
    {
        return $action->icon();
    }

    /**
     * The line drawn for a tool request; none when none was drawn.
     *
     * @param  string  $toolCallId
     * @return Option<ChatMark>
     */
    private static function markOfToolCall(string $toolCallId): Option
    {
        return ChatMark::query()->forToolCall($toolCallId)->option();
    }
}
