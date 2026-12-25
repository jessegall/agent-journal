<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Data\TerminalOutputData;

/**
 * Reads the terminal of a chat: the commands its agents ran, the processes they started, and the files and web pages
 * they read. What a line printed is read apart, as all of it together weighs many times the lines.
 */
final readonly class ChatTerminalReader
{
    /**
     * The types of tool call the terminal shows.
     */
    public const array TOOL_TYPES = [ToolType::Shell, ToolType::Read, ToolType::Web];

    /**
     * How much of the end of its output a process that still runs is listed with.
     */
    private const int RUNNING_OUTPUT_LIMIT = 4000;

    public function __construct(private DriverRunStore $runs, private ProcessReader $processes) {}

    /**
     * The lines of the chat, the newest last, as a terminal fills. Only a process that still runs comes with what it
     * printed, as that changes while it is read.
     *
     * @param  string  $subject  the runs of the chat
     * @return list<ChatTerminalLineData>
     */
    public function linesOf(string $subject): array
    {
        $lines = array_map(self::listedLineOf(...), $this->startedIn($subject));

        usort($lines, static fn (ChatTerminalLineData $first, ChatTerminalLineData $second): int => strcmp(
            $first->key,
            $second->key,
        ));

        return $lines;
    }

    /**
     * All that the lines the keys name printed.
     *
     * @param  string  $subject
     * @param  list<string>  $keys
     * @return list<TerminalOutputData>
     */
    public function outputsOf(string $subject, array $keys): array
    {
        $lines = array_values(ChatTerminalLineData::collect($this->startedIn($subject)));

        return TerminalOutputData::listOf($lines, $keys);
    }

    /**
     * What the agents of the chat ran, read and started.
     *
     * @param  string  $subject
     * @return list<DriverRunToolCall|ProcessResource>
     */
    private function startedIn(string $subject): array
    {
        $calls = $this->runs->toolCallsOf(DriverRunFilters::bySubjects($subject), self::TOOL_TYPES);
        $shown = array_filter($calls, static fn (DriverRunToolCall $call): bool => $call->hasDetail());

        return [...array_values($shown), ...$this->processes->inBackgroundOf($subject)];
    }

    /**
     * The line as the terminal lists it.
     */
    private static function listedLineOf(DriverRunToolCall|ProcessResource $started): ChatTerminalLineData
    {
        $line = ChatTerminalLineData::from($started);

        if ($started instanceof ProcessResource && $started->status->isPending()) {
            return $line->withOutputEnd(self::RUNNING_OUTPUT_LIMIT);
        }

        return $line->withoutOutput();
    }
}
