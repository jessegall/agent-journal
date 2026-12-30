<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Shell\Support\FolderRemover;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Data\StartedAgentActivityData;
use Domain\Chat\Data\StartedAgentCallData;
use Domain\Chat\Data\StartedAgentNowData;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Core\Agents\Enums\WorkStatus;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * Says in plain words what a child agent did and does, from the tools it used. Files it read or changed in a row are
 * one line, but never with one that failed.
 */
#[Scoped]
final readonly class StartedAgentActivityReader
{
    /**
     * How much of the end of an output is shown.
     */
    private const int OUTPUT_LIMIT = 4000;

    /**
     * The most characters of its words a line holds, which fill the widest panel, also after the folder a command
     * starts in.
     */
    private const int WORDS_LIMIT = 240;

    public function __construct(
        private ToolLabelReader $labels,
        private CurrentActor $current,
        private ShownToolCallReader $shown,
    ) {}

    /**
     * What it did, the newest first, as the calls are.
     *
     * @param  list<DriverRunToolCall>  $calls
     * @return list<StartedAgentActivityData>
     */
    public function linesOf(array $calls): array
    {
        $groups = [];

        foreach ($this->shownOf($calls) as $call) {
            $last = array_key_last($groups);

            if ($last !== null && self::canGroup($groups[$last][0], $call)) {
                $groups[$last][] = $call;
            } else {
                $groups[] = [$call];
            }
        }

        return array_map($this->lineOf(...), $groups);
    }

    /**
     * The commands it ran, the newest first, as the calls are.
     *
     * @param  list<DriverRunToolCall>  $calls
     * @return list<ChatTerminalLineData>
     */
    public function commandsOf(array $calls): array
    {
        $commands = array_filter($calls, self::isCommand(...));

        return array_values(array_map(self::commandOf(...), $commands));
    }

    /**
     * The end of what each command the keys name printed.
     *
     * @param  list<DriverRunToolCall>  $calls
     * @param  list<string>  $keys
     * @return list<TerminalOutputData>
     */
    public function outputsOf(array $calls, array $keys): array
    {
        $commands = array_filter($calls, self::isCommand(...));

        return TerminalOutputData::listOf(array_values(array_map(self::printedLineOf(...), $commands)), $keys);
    }

    /**
     * What the line of the call shows once it is open; empty without a call, or for one about a file.
     *
     * @param  Option<DriverRunToolCall>  $call
     * @return list<StartedAgentCallData>
     */
    public function openedCallsOf(Option $call = new None()): array
    {
        return $call
            ->map($this->shownCallOf(...))
            ->filterNot(self::isFileCall(...))
            ->map(static fn (DriverRunToolCall $call): array => [self::openedCallOf($call)])
            ->getOrElse([]);
    }

    /**
     * What it does with a tool that still runs, in the words the agent's own status line uses.
     *
     * @param  DriverRunToolCall  $newest
     * @param  Option<string>  $text  the last it wrote
     * @return StartedAgentNowData
     */
    public function nowOf(DriverRunToolCall $newest, Option $text = new None()): StartedAgentNowData
    {
        $status = WorkStatus::Running;
        $runningSince = $newest->request->createdAt->toIso8601String();

        return StartedAgentNowData::from([
            'status' => $status,
            'label' => $status->label(),
            'line' => $this->pastWordsOf($newest),
            'text' => $text,
            'runningSince' => $runningSince,
        ]);
    }

    /**
     * The calls as far as whoever looks may read them.
     *
     * @param  list<DriverRunToolCall>  $calls
     * @return list<DriverRunToolCall>
     */
    private function shownOf(array $calls): array
    {
        return $this->shown->shownTo($this->current->actor(), $calls);
    }

    /**
     * The call as far as whoever looks may read it.
     */
    private function shownCallOf(DriverRunToolCall $call): DriverRunToolCall
    {
        return $this->shownOf([$call])[0];
    }

    /**
     * The calls of one row as a line, under the key of the first of them, which stays while more are added.
     *
     * @param  non-empty-list<DriverRunToolCall>  $calls
     * @return StartedAgentActivityData
     */
    private function lineOf(array $calls): StartedAgentActivityData
    {
        $newest = $calls[0];
        $request = $newest->request;
        $names = [];

        if (self::isFileCall($newest)) {
            $names = self::fileNamesOf($calls);
        }

        if ($names === []) {
            $words = $this->wordsOfOne($newest);
        } else {
            $words = self::wordsOfFiles($newest, $names);
        }

        $shortWords = Str::limit($words, self::WORDS_LIMIT, '…');
        $isCommand = self::isCommand($newest);
        $canOpenCall = $isCommand || ($names === [] && $newest->hasInput());
        $groupNames = count($names) > 1 ? $names : [];
        $startedAt = CarbonImmutable::parse($request->createdAt);
        $finishedAt = $newest->finishedAt->map(static fn (CarbonInterface $at): string => $at->toIso8601String());

        return StartedAgentActivityData::from([
            'key' => array_last($calls)->request->id,
            'icon' => $newest->request->toolType->icon(),
            'words' => $shortWords,
            'isRawCommand' => $isCommand && $newest->purpose->isEmpty(),
            'names' => $groupNames,
            'canOpenCall' => $canOpenCall,
            'failure' => $this->failureOf($newest),
            'startedAt' => $startedAt,
            'finishedAt' => $finishedAt,
        ]);
    }

    /**
     * The distinct file names in the order of the calls.
     *
     * @param  non-empty-list<DriverRunToolCall>  $calls
     * @return list<string>
     */
    private static function fileNamesOf(array $calls): array
    {
        $names = array_map(self::fileOf(...), $calls);

        return array_values(array_unique($names));
    }

    /**
     * Whether the call runs a command it names.
     */
    private static function isCommand(DriverRunToolCall $call): bool
    {
        return $call->isOf(ToolType::Shell) && $call->hasDetail();
    }

    /**
     * The whole command with the end of what it printed, or any other tool with all it was given and answered.
     */
    private static function openedCallOf(DriverRunToolCall $call): StartedAgentCallData
    {
        if (! self::isCommand($call)) {
            return StartedAgentCallData::ofToolCall($call);
        }

        return StartedAgentCallData::ofCommand(self::printedLineOf($call));
    }

    /**
     * The command with the end of what it printed.
     */
    private static function printedLineOf(DriverRunToolCall $call): ChatTerminalLineData
    {
        return ChatTerminalLineData::fromDriverRunToolCall($call)->withOutputEnd(self::OUTPUT_LIMIT);
    }

    /**
     * The command, without what it printed.
     */
    private static function commandOf(DriverRunToolCall $call): ChatTerminalLineData
    {
        return ChatTerminalLineData::fromDriverRunToolCall($call)->withoutOutput();
    }

    /**
     * What the tool did, in the past; a command is never named by its text.
     */
    public function pastWordsOf(DriverRunToolCall $newest): string
    {
        $call = $this->shownCallOf($newest);

        if (self::isFileCall($call)) {
            return self::wordsOfFiles($call, [self::fileOf($call)]);
        }

        if ($call->isOf(ToolType::Shell)) {
            return $call->purpose->getOrElse($this->labels->labelOf($call->toolName()));
        }

        return $this->wordsOfOne($call);
    }

    /**
     * What one tool that is about no file did: what the agent wrote with a command or the command itself, and for any
     * other tool its words with what it was given.
     */
    private function wordsOfOne(DriverRunToolCall $call): string
    {
        $label = $this->labels->labelOf($call->toolName());

        if ($call->isOf(ToolType::Shell)) {
            return $call->purpose->orElse($call->request->detail)->getOrElse($label);
        }

        return $call->request->detail
            ->map(static fn (string $detail): string => __('chat.pages.started_agents.did.named', [
                'label' => $label,
                'detail' => $detail,
            ]))
            ->getOrElse($label);
    }

    /**
     * What was done with the files: the name of the one, or how many.
     *
     * @param  DriverRunToolCall  $call
     * @param  non-empty-list<string>  $names
     * @return string
     */
    private static function wordsOfFiles(DriverRunToolCall $call, array $names): string
    {
        $key = self::isChange($call) ? 'chat.pages.started_agents.did.write' : 'chat.pages.started_agents.did.read';

        return trans_choice($key, count($names), ['name' => basename($names[0])]);
    }

    /**
     * Whether the two are the same work on files, and neither went wrong.
     */
    private static function canGroup(DriverRunToolCall $newer, DriverRunToolCall $older): bool
    {
        $areFiles = self::isFileCall($newer) && self::isFileCall($older);
        $hasProblem = self::hasProblem($newer) || self::hasProblem($older);

        return $areFiles && ! $hasProblem && self::isChange($newer) === self::isChange($older);
    }

    /**
     * Whether the call was refused or failed.
     */
    private static function hasProblem(DriverRunToolCall $call): bool
    {
        return $call->isRefused() || $call->hasFailed;
    }

    /**
     * Whether the call reads or changes one file it names.
     */
    private static function isFileCall(DriverRunToolCall $call): bool
    {
        return $call->hasDetail() && ($call->isAboutFile || self::isChange($call));
    }

    /**
     * Whether the call changes a file.
     */
    private static function isChange(DriverRunToolCall $call): bool
    {
        return $call->isOf(ToolType::Write);
    }

    /**
     * The path of the file the call is about, from the folder the agent works in.
     */
    private static function fileOf(DriverRunToolCall $call): string
    {
        $request = $call->request;

        return FolderRemover::remove($request->detail->get(), $call->workingFolder);
    }

    /**
     * The word for how the call went wrong; none for one that went well or still runs.
     *
     * @param  DriverRunToolCall  $call
     * @return Option<string>
     */
    private function failureOf(DriverRunToolCall $call): Option
    {
        if ($call->isRefused()) {
            return new Some(__('chat.pages.started_agents.did.refused'));
        }

        return Option::when($call->hasFailed, $this->labels->failedWord(...));
    }
}
