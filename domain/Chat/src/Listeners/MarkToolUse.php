<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\HookCalled;
use App\Engine\States\Enums\HookType;
use Domain\Chat\ChatSubject;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\UpdateChatMark\UpdateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Dtos\SearchToolHit;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Models\ChatMark;
use PhpOption\Option;

/**
 * Draws a mark in the chat a run works for: the tool the agent is using, and done when it stops.
 */
final readonly class MarkToolUse
{
    private const string DETAIL_LABEL = 'About';

    /**
     * The journal's search tool, and the detail its mark shows once it answered.
     */
    private const string SEARCH_TOOL = 'mcp__journal__search';

    private const string RESULTS_LABEL = 'Results';

    public function __construct(private CommandBus $commands) {}

    /**
     * Creates a chat mark for a tool an agent asks to use in a chat, unless its turn was stopped.
     */
    public function handle(HookCalled $call): void
    {
        $this->countSearchResults($call);
        $chat = ChatSubject::chatIdOf($call->subject)->filterNot(ChatMark::isTurnStoppedIn(...));

        foreach ($chat as $inboxId) {
            foreach (self::markTypeOf($call->event) as $type) {
                $details = self::detailsOf($call);

                $data = CreateChatMarkData::from([
                    'type' => $type,
                    'subject' => $call->toolName,
                    'details' => $details,
                ]);

                $this->commands->dispatch(
                    new CreateChatMarkCommand($call->actorId, $inboxId, $data, self::toolCallIdOf($call)),
                );
            }
        }
    }

    /**
     * The mark a hook moment shows: using a tool; none for any other moment, as a turn ends with the agent's reply.
     *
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
     * @return array<string, string>
     */
    private static function detailsOf(HookCalled $call): array
    {
        if ($call->detail->isEmpty()) {
            return [];
        }

        return [
            self::DETAIL_LABEL => $call->detail->get(),
        ];
    }

    /**
     * Gives the mark of a finished journal search the number of results it returned.
     */
    private function countSearchResults(HookCalled $call): void
    {
        if (! self::isFinishedSearch($call)) {
            return;
        }

        $mark = $call->toolUseId->flatMap(self::markOfToolCall(...));
        $count = $call->response->map(self::resultCountOf(...));

        foreach ($mark as $found) {
            foreach ($count as $results) {
                $data = UpdateChatMarkData::from(['label' => self::RESULTS_LABEL, 'value' => (string) $results]);
                $this->commands->dispatch(new UpdateChatMarkCommand($found->id, $data));
            }
        }
    }

    /**
     * Whether the hook call is the end of a journal search.
     */
    private static function isFinishedSearch(HookCalled $call): bool
    {
        return HookType::tryFrom($call->event) === HookType::ToolFinished && $call->toolName === self::SEARCH_TOOL;
    }

    /**
     * The mark drawn for a tool call; none when none was drawn.
     *
     * @return Option<ChatMark>
     */
    private static function markOfToolCall(string $toolCallId): Option
    {
        return ChatMark::query()->ofToolCall($toolCallId)->option();
    }

    /**
     * How many results a search answer holds: the length of the list it is.
     */
    private static function resultCountOf(string $response): int
    {
        $isList = str_starts_with(ltrim($response), '[');

        if (! $isList) {
            return 0;
        }

        return count(SearchToolHit::collect(json_decode($response, true)));
    }

    /**
     * The id of the tool call the mark shows: the shell call's, or the tool call's for any other tool.
     *
     * @return Option<string>
     */
    private static function toolCallIdOf(HookCalled $call): Option
    {
        return $call->toolCallId()->orElse($call->toolUseId);
    }
}
