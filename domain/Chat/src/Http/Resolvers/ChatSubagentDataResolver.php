<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Data\ChatEditedFileData;
use Domain\Chat\Data\ChatSubagentData;
use Domain\Chat\Data\SubagentLineData;
use Domain\Chat\Data\SubagentNowData;
use Domain\Chat\Data\SubagentReaderData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Support\SubagentActivityReader;
use Domain\Chat\Support\SubagentFacts;
use Domain\Chat\Support\SubagentWorkReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentActivity;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Enums\SubagentStatus;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the subagent open in the panel beside a chat, with what it works on and what it did.
 *
 * @implements PageResolver<ChatSubagentData>
 */
final readonly class ChatSubagentDataResolver implements PageResolver
{
    public function __construct(
        private ChatSubagentRequest $request,
        private AgentsApi $agents,
        private DriverRegistry $drivers,
        private DriverRunStore $runs,
        private SubagentActivityReader $activities,
        private SubagentWorkReader $work,
    ) {}

    /**
     * The event groups that change what a subagent works on.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array
    {
        return $this->work->reloadSignals();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatSubagentData
    {
        $agent = $this->request->record();
        $progress = $this->agents->subagentProgressOf([$agent->id])[$agent->id] ?? throw new NotFoundHttpException();
        $activity = $this->agents->subagentActivityOf($agent->id);
        $messages = $this->agents->conversationWithSubagent($agent->id);
        $inboxId = (string) $this->request->route('inbox');
        $parent = $this->parentNameOf($agent);
        $run = $this->runOf($agent, $progress);

        return new ChatSubagentData(
            key: $agent->id,
            name: $agent->name,
            parentName: $parent,
            reader: SubagentReaderData::ofSubagent($agent, $progress, self::originOf($parent), $this->runsOn($agent)),
            stop: $this->stopOf($run),
            now: $this->nowOf($agent, $progress, $activity, $messages, $run, $inboxId),
            reportHtml: $progress->result->map(SafeMarkdown::htmlOf(...)),
            changedAt: $progress->changedAt,
            work: $progress->work,
            records: $this->work->recordsOf($inboxId, $agent->actorId),
            log: $this->work->logOf($inboxId, $agent->actorId),
            messages: self::linesOf($messages, $agent, $parent),
            activity: $this->activities->linesOf($activity->toolCalls),
            files: ChatEditedFileData::grouped($activity->fileChanges),
        );
    }

    /**
     * What the subagent is doing or waiting for, with its last activity when idle.
     *
     * @param  AgentContract  $agent
     * @param  SubagentProgress  $progress
     * @param  SubagentActivity  $activity
     * @param  array<string, SubagentMessageContent>  $messages
     * @param  Option<DriverRun>  $run
     * @param  string  $inboxId
     * @return Option<SubagentNowData>
     */
    private function nowOf(
        AgentContract $agent,
        SubagentProgress $progress,
        SubagentActivity $activity,
        array $messages,
        Option $run,
        string $inboxId,
    ): Option {
        if ($progress->isFinished()) {
            return new None();
        }

        if ($progress->isInterrupted()) {
            $reason = new Some(__('chat.pages.subagents.interrupted_reason'));

            return new Some(new SubagentNowData($progress->status, $progress->status->label(), $reason));
        }

        $text = Option::fromValue(array_last($messages))
            ->filter(static fn (SubagentMessageContent $message): bool => $message->isBySubagent)
            ->flatMap(static fn (SubagentMessageContent $message): Option => $message->text);

        $awaited = $agent->isNative ? new None() : $this->agents->statusIn($agent->actorId, $inboxId)->awaited;

        foreach ($awaited as $name) {
            $reason = new Some(__('chat.pages.subagents.now.waiting_for', ['name' => $name]));
            $label = __('chat.agent_bar.waiting_label');

            return new Some(new SubagentNowData(SubagentStatus::Waiting, $label, $reason, $text));
        }

        $newest = Option::fromArraysValue($activity->toolCalls, 0);

        if (! $progress->isRunning()) {
            $last = $newest->map($this->activities->pastWordsOf(...));

            return new Some(new SubagentNowData($progress->status, __('chat.agent_bar.idle'), $last, $text));
        }

        return $newest->filter(static fn (DriverRunToolCall $call): bool => self::isCurrentTool($call, $agent, $run))
            ->map(fn (DriverRunToolCall $call): SubagentNowData => $this->activities->nowOf($call, $text))
            ->orElse(new Some(new SubagentNowData(
                $progress->status,
                __('chat.agent_bar.thinking_label'),
                text: $text,
            )));
    }

    /**
     * Whether the tool still runs in the current turn.
     *
     * @param  DriverRunToolCall  $call
     * @param  AgentContract  $agent
     * @param  Option<DriverRun>  $run
     * @return bool
     */
    private static function isCurrentTool(DriverRunToolCall $call, AgentContract $agent, Option $run): bool
    {
        if ($call->finishedAt->isDefined() || $call->request->refusal->isDefined()) {
            return false;
        }

        return $agent->isNative || $run->map(static fn (DriverRun $open): string => $open->id)
            ->select($call->request->driverRunId)->isDefined();
    }

    /**
     * The subagent's own current run, when the journal can stop it.
     *
     * @param  AgentContract  $agent
     * @param  SubagentProgress  $progress
     * @return Option<DriverRun>
     */
    private function runOf(AgentContract $agent, SubagentProgress $progress): Option
    {
        if ($agent->isNative || ! $progress->isRunning()) {
            return new None();
        }

        return $this->runs->openRunOfActor($agent->actorId);
    }

    /**
     * The way to stop the run, until a stop has been requested.
     *
     * @param  Option<DriverRun>  $run
     * @return Option<PageActionData>
     */
    private function stopOf(Option $run): Option
    {
        return $run
            ->filterNot(static fn (DriverRun $run): bool => $run->is_stop_requested)
            ->map(static fn (DriverRun $run): PageActionData => PageActionData::ofCommand(
                __('chat.pages.subagents.stop'),
                StopDriverRunCommand::class,
                $run->id,
            ));
    }

    /**
     * The name of the agent that started it; none once that was deleted.
     *
     * @param  AgentContract  $agent
     * @return Option<string>
     */
    private function parentNameOf(AgentContract $agent): Option
    {
        return Option::fromValue($this->agents->findMany(AgentFilters::parentOf($agent->actorId))->first())
            ->map(static fn (AgentContract $parent): string => $parent->name);
    }

    /**
     * What it runs on: its driver, its model and how hard that thinks.
     */
    private function runsOn(AgentContract $agent): string
    {
        return SubagentFacts::withPlace($agent, $this->drivers->markOf($agent->driver)->label);
    }

    /**
     * Who started it, in words; none once that agent was deleted.
     *
     * @param  Option<string>  $parent
     * @return Option<string>
     */
    private static function originOf(Option $parent): Option
    {
        return $parent->map(static fn (string $name): string => __('chat.pages.subagents.started_by', ['parent' => $name]));
    }

    /**
     * What it and its agent wrote each other, without what holds no words.
     *
     * @param  array<string, SubagentMessageContent>  $messages
     * @param  AgentContract  $agent
     * @param  Option<string>  $parent
     * @return list<SubagentLineData>
     */
    private static function linesOf(array $messages, AgentContract $agent, Option $parent): array
    {
        $lines = [];

        foreach ($messages as $id => $message) {
            foreach ($message->text as $text) {
                $writer = $message->isBySubagent ? $agent->name : $parent->getOrElse(self::deletedAgent());
                $html = SafeMarkdown::htmlOf($text);

                $lines[] = new SubagentLineData($id, $writer, $message->isBySubagent, $html, $message->writtenAt);
            }
        }

        return $lines;
    }

    /**
     * The name of an agent that was deleted.
     */
    private static function deletedAgent(): string
    {
        return __('chat.pages.subagents.deleted_agent');
    }
}
