<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Shell\Support\FolderRemover;
use App\Enums\Icon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Data\SubagentActivityData;
use Domain\Chat\Data\SubagentNowData;
use Domain\Core\Agents\Enums\SubagentStatus;

/**
 * Says in plain words what a subagent did and does, from the tools it used. Files it read or changed in a row are one
 * line, but never with one that failed.
 */
final readonly class SubagentActivityReader
{
    /**
     * How much of the end of an output is shown.
     */
    private const int OUTPUT_LIMIT = 4000;

    public function __construct(private ToolLabelReader $labels) {}

    /**
     * What it did, the newest first, as the calls are.
     *
     * @param  list<DriverRunToolCall>  $calls
     * @return list<SubagentActivityData>
     */
    public function linesOf(array $calls): array
    {
        $rows = [];

        foreach ($calls as $call) {
            $last = array_key_last($rows);

            if ($last !== null && self::belongTogether($rows[$last][0], $call)) {
                $rows[$last][] = $call;
            } else {
                $rows[] = [$call];
            }
        }

        return array_map($this->lineOf(...), $rows);
    }

    /**
     * The status of a tool call still running in the subagent's turn.
     *
     * @param  DriverRunToolCall  $newest
     * @param  Option<string>  $text  the last it wrote
     * @return SubagentNowData
     */
    public function nowOf(DriverRunToolCall $newest, Option $text): SubagentNowData
    {
        $type = $newest->request->toolType;
        $label = match ($type) {
            ToolType::Read => __('chat.pages.subagents.now.reading'),
            ToolType::Write => __('chat.pages.subagents.now.writing'),
            default => __('chat.pages.subagents.now.running'),
        };
        $since = new Some($newest->request->createdAt->toIso8601String());
        $line = $this->presentWordsOf($newest);

        return new SubagentNowData(SubagentStatus::Running, $label, $line, $text, $since);
    }

    /**
     * The calls of one row as a line, under the key of the first of them, which stays while more are added.
     *
     * @param  non-empty-list<DriverRunToolCall>  $calls
     * @return SubagentActivityData
     */
    private function lineOf(array $calls): SubagentActivityData
    {
        $newest = $calls[0];
        $request = $newest->request;
        $names = self::isAboutFile($newest) ? array_values(array_unique(array_map(self::fileOf(...), $calls))) : [];

        $command = Option::when(
            $request->toolType->is(ToolType::Shell) && $newest->hasDetail(),
            static fn (): ChatTerminalLineData => ChatTerminalLineData::fromDriverRunToolCall($newest)
                ->withOutputEnd(self::OUTPUT_LIMIT),
        );

        return new SubagentActivityData(
            array_last($calls)->request->id,
            self::iconOf($newest),
            $names === [] ? $this->wordsOfOne($newest) : self::wordsOfFiles($newest, $names),
            $command->isDefined() && $newest->purpose->isEmpty(),
            count($names) > 1 ? $names : [],
            $command,
            self::failureOf($newest),
            CarbonImmutable::parse($request->createdAt),
            $newest->finishedAt->map(static fn (CarbonInterface $at): string => $at->toIso8601String()),
        );
    }

    /**
     * Names the running command or the subject of the tool.
     *
     * @param  DriverRunToolCall  $call
     * @return Option<string>
     */
    private function presentWordsOf(DriverRunToolCall $call): Option
    {
        if (self::isAboutFile($call)) {
            return new Some(basename(self::fileOf($call)));
        }

        return match ($call->request->toolType) {
            ToolType::Shell => $call->request->detail->map(
                static fn (string $command): string => __('chat.pages.subagents.now.command', ['command' => $command]),
            )->orElse($call->purpose),
            ToolType::Read, ToolType::Write => $call->request->detail,
            ToolType::Subagent => new Some(__('chat.pages.subagents.now.subagent')),
            default => new Some($this->wordsOfOne($call)),
        };
    }

    /**
     * What the tool did, in the past; a command is never named by its text.
     */
    public function pastWordsOf(DriverRunToolCall $call): string
    {
        if (self::isAboutFile($call)) {
            return self::wordsOfFiles($call, [self::fileOf($call)]);
        }

        if ($call->request->toolType->is(ToolType::Shell)) {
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

        if ($call->request->toolType->is(ToolType::Shell)) {
            return $call->purpose->orElse($call->request->detail)->getOrElse($label);
        }

        return $call->request->detail
            ->map(static fn (string $detail): string => __('chat.pages.subagents.did.named', [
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
        $key = self::isChange($call) ? 'chat.pages.subagents.did.write' : 'chat.pages.subagents.did.read';

        return trans_choice($key, count($names), ['name' => basename($names[0])]);
    }

    /**
     * Whether the two are the same work on files, and neither went wrong.
     */
    private static function belongTogether(DriverRunToolCall $newer, DriverRunToolCall $older): bool
    {
        $areFiles = self::isAboutFile($newer) && self::isAboutFile($older);
        $areWell = self::failureOf($newer)->isEmpty() && self::failureOf($older)->isEmpty();

        return $areFiles && $areWell && self::isChange($newer) === self::isChange($older);
    }

    /**
     * Whether the call reads or changes one file it names.
     */
    private static function isAboutFile(DriverRunToolCall $call): bool
    {
        return $call->hasDetail() && ($call->isAboutFile || self::isChange($call));
    }

    /**
     * Whether the call changes a file.
     */
    private static function isChange(DriverRunToolCall $call): bool
    {
        return $call->request->toolType->is(ToolType::Write);
    }

    /**
     * The path of the file the call is about, from the folder the agent works in.
     */
    private static function fileOf(DriverRunToolCall $call): string
    {
        return FolderRemover::remove($call->request->detail->get(), $call->workingFolder);
    }

    /**
     * The word for how the call went wrong; none for one that went well or still runs.
     *
     * @param  DriverRunToolCall  $call
     * @return Option<string>
     */
    private static function failureOf(DriverRunToolCall $call): Option
    {
        if ($call->request->refusal->isDefined()) {
            return new Some(__('chat.pages.subagents.did.refused'));
        }

        return Option::when($call->hasFailed, static fn (): string => __('chat.pages.subagents.did.failed'));
    }

    /**
     * The icon of the tool's sort of work.
     */
    private static function iconOf(DriverRunToolCall $call): Icon
    {
        return match ($call->request->toolType) {
            ToolType::Read => Icon::Book,
            ToolType::Write => Icon::File,
            ToolType::Shell => Icon::Terminal,
            ToolType::Journal => Icon::Records,
            ToolType::Subagent => Icon::Agents,
            ToolType::Skill, ToolType::Other => Icon::Command,
        };
    }
}
