<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\States\Enums\HookType;
use App\Mcp\ToolLabelReader;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\Option;

/**
 * Draws a mark in the chat a run works for: the tool the agent is using, and done when it stops.
 */
final readonly class MarkToolUse implements DisplayOnly
{
    public function __construct(
        private CommandBus $commands,
        private ToolLabelReader $labels,
        private InboxesApi $inboxes,
        private DriverRunStore $runs,
    ) {}

    /**
     * Creates a chat mark for a tool an agent asks to use in a chat, unless its turn was stopped.
     */
    public function handle(HookCalled $call): void
    {
        $this->addResult($call);

        $chat = InboxSubject::inboxIdOf($call->subject)
            ->filter($this->inboxes->exists(...))
            ->filterNot(fn (string $inboxId): bool => $this->isRunStoppedIn($inboxId, $call->runId));

        foreach ($chat as $inboxId) {
            foreach (self::markTypeOf($call->event) as $type) {
                $details = self::detailsOf($call);

                $data = CreateChatMarkData::from([
                    'type' => $type,
                    'subject' => $call->toolName,
                    'details' => $details,
                ]);

                $this->commands->dispatch(
                    new CreateChatMarkCommand($inboxId, $data, self::toolCallIdOf($call)),
                );
            }
        }
    }

    /**
     * The mark a hook moment shows: using a tool; none for any other moment, as a turn ends with the agent's reply.
     *
     * @param  string  $event
     * @return Option<ChatMarkType>
     */
    private static function markTypeOf(string $event): Option
    {
        $type = match (HookType::tryFrom($event)) {
            HookType::ToolRequested => ChatMarkType::Using,
            default => null,
        };

        return Option::fromValue($type);
    }

    /**
     * The mark's details: the few words of the tool's input that say what the call does; none when it says nothing.
     *
     * @param  HookCalled  $call
     * @return array<string, string>
     */
    private static function detailsOf(HookCalled $call): array
    {
        if ($call->detail->isEmpty()) {
            return [];
        }

        return [
            __('chat.listeners.mark_tool_use.detail_label') => $call->detail->get(),
        ];
    }

    /**
     * Gives the mark of a finished tool what the tool answered, when the tool can say that in a few words.
     */
    private function addResult(HookCalled $call): void
    {
        if (HookType::tryFrom($call->event)->isNot(HookType::ToolFinished)) {
            return;
        }

        $summary = $call->response->flatMap(
            fn (string $output): Option => $this->labels->summaryOf($call->toolName, $output),
        );

        foreach ($summary as $result) {
            foreach ($call->toolUseId->flatMap(self::markOfToolCall(...)) as $mark) {
                $data = UpdateChatMarkData::from([
                    'label' => __('chat.listeners.mark_tool_use.result_label'),
                    'value' => $result,
                ]);

                $this->commands->dispatch(new UpdateChatMarkCommand($mark->id, $data));
            }
        }
    }

    /**
     * Whether the newest mark of the chat stops this run; a run that started after the stop is a new turn.
     */
    private function isRunStoppedIn(string $inboxId, string $runId): bool
    {
        foreach (ChatMark::query()->turnStoppedIn($inboxId)->option() as $stop) {
            return $stop->stopsRunStartedAt($this->runs->startOf($runId));
        }

        return false;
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

    /**
     * The id of the tool call the mark shows: the shell call's, or the tool call's for any other tool.
     *
     * @param  HookCalled  $call
     * @return Option<string>
     */
    private static function toolCallIdOf(HookCalled $call): Option
    {
        return $call->toolCallId()->orElse($call->toolUseId);
    }
}
