<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Drivers\DriverRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatSubagentData;
use Domain\Chat\Data\SubagentNowData;
use Domain\Chat\Data\SubagentReaderData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\AccountLabelReader;
use Domain\Chat\Support\SubagentActivityReader;
use Domain\Chat\Support\SubagentFactWriter;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStatuses;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\SubagentMessageContent;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\SubagentMessageContents;
use Domain\Core\Agents\SubagentMessageFilters;
use Domain\Core\Agents\SubagentProgresses;
use Domain\Core\Agents\SubagentToolCalls;
use Illuminate\Support\Collection;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the head of the subagent open in the panel beside a chat: what it is and what it does now.
 *
 * @implements PageResolver<ChatSubagentData>
 */
final readonly class ChatSubagentDataResolver implements PageResolver
{
    public function __construct(
        private ChatSubagentRequest $request,
        private AgentsApi $agents,
        private SubagentToolCalls $calls,
        private AgentStatuses $statuses,
        private SubagentProgresses $progress,
        private SubagentMessageContents $contents,
        private DriverRegistry $drivers,
        private DriverRunStore $runs,
        private SubagentActivityReader $activities,
        private AccountLabelReader $accounts,
        private ChatPolicy $chats,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatSubagentData
    {
        $agent = $this->request->record();

        $progress = $this->agents->findMany(AgentFilters::all()->only($agent->id), $this->progress)->first()
            ?? throw new NotFoundHttpException();

        $parentName = $this->parentNameOf($agent);
        $run = $this->runOf($agent, $progress);
        $runsOn = $this->runsOn($agent);
        $origin = self::originOf($parentName);

        return new ChatSubagentData(
            key: $agent->id,
            name: $agent->name,
            parentName: $parentName,
            reader: SubagentReaderData::ofSubagent($agent, $progress, $origin, $runsOn),
            stop: $this->stopOf($run->filter($this->mayStop(...))),
            now: $this->nowOf($agent, $progress, $run),
        );
    }

    /**
     * What the subagent is doing or waiting for, with its last activity when idle.
     *
     * @param  AgentContract  $agent
     * @param  SubagentProgress  $progress
     * @param  Option<DriverRunContract>  $run
     * @return Option<SubagentNowData>
     */
    private function nowOf(
        AgentContract $agent,
        SubagentProgress $progress,
        Option $run = new None(),
    ): Option {
        if ($progress->isFinished()) {
            return new None();
        }

        $filters = AgentFilters::all()->only($agent->id);
        $calls = $this->agents->findMany($filters, $this->calls)->sole();

        $messages = $this->agents->findSubagentMessages(
            SubagentMessageFilters::withSubagent($agent->id),
            $this->contents,
        );

        $text = Option::fromValue($messages->last())
            ->filter(static fn (SubagentMessageContent $message): bool => $message->isBySubagent)
            ->flatMap(static fn (SubagentMessageContent $message): Option => $message->text);

        $newest = Option::fromArraysValue($calls, 0);

        if (! $progress->isRunning()) {
            $inboxId = (string) $this->request->route('inbox');

            $wasInterrupted = $agent->isNative && $progress->status->is(SubagentStatus::Interrupted);

            $line = match (true) {
                $wasInterrupted => new Some(__('chat.pages.subagents.interrupted_reason')),
                $progress->status->is(SubagentStatus::Waiting) => $this->agents->findMany(
                    $filters,
                    $this->statuses->inInbox($inboxId),
                )->sole()->awaited,
                default => $newest->map($this->activities->pastWordsOf(...)),
            };

            return new Some(new SubagentNowData($progress->status, $progress->label(), $line, $text));
        }

        return $newest->filter(self::isCurrentTool(?, $agent, $run))
            ->map($this->activities->nowOf(?, $text))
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
     * @param  Option<DriverRunContract>  $run
     * @return bool
     */
    private static function isCurrentTool(DriverRunToolCall $call, AgentContract $agent, Option $run = new None()): bool
    {
        if ($call->finishedAt->isDefined() || $call->isRefused()) {
            return false;
        }

        return $agent->isNative || $run->map(static fn (DriverRunContract $open): string => $open->id)
            ->select($call->request->driverRunId)->isDefined();
    }

    /**
     * The subagent's own current run, when the journal can stop it.
     *
     * @param  AgentContract  $agent
     * @param  SubagentProgress  $progress
     * @return Option<DriverRunContract>
     */
    private function runOf(AgentContract $agent, SubagentProgress $progress): Option
    {
        if ($agent->isNative || ! $progress->isRunning()) {
            return new None();
        }

        return $this->runs->findFirst(DriverRunFilters::byActors($agent->actorId)->open());
    }

    /**
     * Whether the viewer may stop what runs in the chat, which somebody who only reads along may not.
     */
    private function mayStop(): bool
    {
        return $this->chats->write((string) $this->request->route('inbox'));
    }

    /**
     * The way to stop the run, until a stop has been requested.
     *
     * @param  Option<DriverRunContract>  $run
     * @return Option<PageActionData>
     */
    private function stopOf(Option $run = new None()): Option
    {
        return $run
            ->filterNot(static fn (DriverRunContract $run): bool => $run->isStopRequested)
            ->map(static fn (DriverRunContract $run): PageActionData => PageActionData::ofCommand(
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
        return $this->agents->findFirst(AgentFilters::parentOf($agent->actorId))
            ->map(static fn (AgentContract $parent): string => $parent->name);
    }

    /**
     * What it runs on: its driver, its account, its model and how hard that thinks.
     */
    private function runsOn(AgentContract $agent): string
    {
        $accounts = $this->accounts->labelsOf(new Collection([$agent]));
        $account = Option::fromArraysValue($accounts, $agent->id);

        return SubagentFactWriter::withPlace($agent, $this->drivers->markOf($agent->driver)->label, $account);
    }

    /**
     * Who started it, in words; none once that agent was deleted.
     *
     * @param  Option<string>  $parent
     * @return Option<string>
     */
    private static function originOf(Option $parent = new None()): Option
    {
        return $parent->map(static fn (string $name): string => __('chat.pages.subagents.started_by', [
            'parent' => $name,
        ]));
    }
}
