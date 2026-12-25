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
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Events\HookCalled;
use App\Enums\Icon;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Contracts\ToolMark;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Enums\MarkDetailType;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\SearchMarkReader;
use Domain\Chat\Support\ToolLabelReader;
use Domain\Chat\Support\ToolMarkRegistry;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Spatie\LaravelData\Optional;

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
     * Writes one line for a tool an agent requests to use in a chat, in the words of its domain, or Request refused
     * when the journal refused it. Nothing for a stopped run, a shell call, a tool of a subagent, or a tool that shows
     * in another place or at another moment.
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

        $isRefused = $call->decision->is(HookDecision::Deny);
        $getsLine = $call->isToolRequest() && ($isRefused || $this->isShownAtRequest($call, $toolName));

        // Most calls get no line, so the chat is read only for one that does.
        if (! $getsLine) {
            return;
        }

        $inboxId = InboxSubject::inboxIdOf($call->subject);

        foreach ($inboxId->flatMap($this->inboxes->findById(...)) as $inbox) {
            if ($isRefused) {
                $this->markRefusal($inbox->id, $call, $toolName);
            } else {
                $this->markRequest($inbox->id, $call, $toolName);
            }
        }
    }

    /**
     * Whether the tool's line shows at its request: a call that runs no shell line, loads no skill and starts no
     * subagent, of a tool whose action is a request, or of a tool the journal does not know, which shows as a plain
     * request.
     */
    private function isShownAtRequest(HookCalled $call, string $toolName): bool
    {
        $showsElsewhere = $call->shell->isDefined() || $call->loadedSkill->isDefined() || $call->isSubagentRequest;

        if ($showsElsewhere) {
            return false;
        }

        $step = $this->toolMarks->markOf($toolName)->map(self::stepOf(...))->getOrElse(MarkStep::Request);

        return $step->is(MarkStep::Request);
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
     * Gives the line of a finished request that the tool failed, or what it answered, when the tool says that in a few
     * words of its own.
     */
    private function addResult(HookCalled $call, string $toolName): void
    {
        if ($call->isFailedTool) {
            $this->addDetail($call, $toolName, MarkDetailType::Failure, $this->labels->failedWord());

            return;
        }

        foreach ($call->response->flatMap($this->labels->summaryOf($toolName, ?)) as $result) {
            $this->addDetail($call, $toolName, MarkDetailType::Result, $result);
        }
    }

    /**
     * Gives the line of the finished request the detail; nothing without such a line.
     */
    private function addDetail(HookCalled $call, string $toolName, MarkDetailType $type, string $value): void
    {
        foreach ($this->runs->requestFor($call)->flatMap(self::markOfToolCall(...)) as $mark) {
            $data = UpdateChatMarkData::new($type->value, $value, $this->searchOf($call, $toolName, $mark));

            $this->commands->dispatch(new UpdateChatMarkCommand($mark->id, $data));
        }
    }

    /**
     * The journal search behind a mark, when the tool reported results.
     */
    private function searchOf(HookCalled $call, string $toolName, ChatMark $mark): ChatSearchData|Optional
    {
        if (! $this->searches->recognizes($toolName)) {
            return Optional::create();
        }

        $requestId = $mark->tool_call_id->get();
        $filters = DriverRunFilters::bySubjects($call->subject);

        return $this->runs->toolCallOf($filters, ToolType::cases(), $requestId)
            ->flatMap($this->searches->read(?, $call->response))
            ->getOrCall(Optional::create(...));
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
