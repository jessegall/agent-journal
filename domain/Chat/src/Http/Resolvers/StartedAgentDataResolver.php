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
use Domain\Chat\Data\StartedAgentData;
use Domain\Chat\Data\StartedAgentNowData;
use Domain\Chat\Data\StartedAgentReaderData;
use Domain\Chat\Http\Requests\StartedAgentRequest;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\AccountLabelReader;
use Domain\Chat\Support\StartedAgentActivityReader;
use Domain\Chat\Support\StartedAgentFactWriter;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStatuses;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\WorkMessageContent;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\WorkMessageContents;
use Domain\Core\Agents\WorkMessageFilters;
use Domain\Core\Agents\WorkProgresses;
use Domain\Core\Agents\WorkToolCalls;
use Illuminate\Support\Collection;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reads the head of the child agent open in the panel beside a chat: what it is and what it does now.
 *
 * @implements PageResolver<StartedAgentData>
 */
final readonly class StartedAgentDataResolver implements PageResolver
{
    /**
     * How many of the newest messages are looked at for the last words, as one that was deleted says nothing.
     */
    private const int NEWEST_MESSAGES = 5;

    public function __construct(
        private StartedAgentRequest $request,
        private AgentsApi $agents,
        private WorkToolCalls $calls,
        private AgentStatuses $statuses,
        private WorkProgresses $progress,
        private WorkMessageContents $contents,
        private DriverRegistry $drivers,
        private DriverRunStore $runs,
        private StartedAgentActivityReader $activities,
        private AccountLabelReader $accounts,
        private ChatPolicy $chats,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): StartedAgentData
    {
        $agent = $this->request->record();

        $progress = $this->agents->findMany(AgentFilters::all()->only($agent->id), $this->progress)->first()
            ?? throw new NotFoundHttpException();

        $parentName = $this->parentNameOf($agent);
        $run = $this->runOf($agent, $progress);
        $runsOn = $this->runsOn($agent);
        $origin = self::originOf($parentName);

        return new StartedAgentData(
            key: $agent->id,
            name: $agent->name,
            parentName: $parentName,
            reader: StartedAgentReaderData::ofChild($agent, $progress, $origin, $runsOn),
            stop: $this->stopOf($run->filter($this->mayStop(...))),
            now: $this->nowOf($agent, $progress, $run),
        );
    }

    /**
     * What the child agent is doing or waiting for, with its last activity when idle.
     *
     * @param  AgentContract  $agent
     * @param  WorkProgress  $progress
     * @param  Option<DriverRunContract>  $run
     * @return Option<StartedAgentNowData>
     */
    private function nowOf(
        AgentContract $agent,
        WorkProgress $progress,
        Option $run = new None(),
    ): Option {
        if ($progress->isFinished()) {
            return new None();
        }

        $filters = AgentFilters::all()->only($agent->id);
        $calls = $this->agents->findMany($filters, $this->calls->newest())->sole();

        $messages = $this->agents->findWorkMessages(
            WorkMessageFilters::withChild($agent->id)->last(self::NEWEST_MESSAGES),
            $this->contents,
        );

        $text = Option::fromValue($messages->last())
            ->filter(static fn (WorkMessageContent $message): bool => $message->isByAssignee)
            ->flatMap(static fn (WorkMessageContent $message): Option => $message->text);

        $newest = Option::fromArraysValue($calls, 0);

        if (! $progress->isRunning()) {
            $inboxId = (string) $this->request->route('inbox');

            $wasInterrupted = $agent->isNative && $progress->status->is(WorkStatus::Interrupted);

            $line = match (true) {
                $wasInterrupted => new Some(__('chat.pages.started_agents.interrupted_reason')),
                $progress->status->is(WorkStatus::Waiting) => $this->agents->findMany(
                    $filters,
                    $this->statuses->inInbox($inboxId),
                )->sole()->awaited,
                default => $newest->map($this->activities->pastWordsOf(...)),
            };

            return new Some(new StartedAgentNowData($progress->status, $progress->label(), $line, $text));
        }

        return $newest->filter(self::isCurrentTool(?, $agent, $run))
            ->map($this->activities->nowOf(?, $text))
            ->orElse(new Some(new StartedAgentNowData(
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
     * The child agent's own current run, when the journal can stop it.
     *
     * @param  AgentContract  $agent
     * @param  WorkProgress  $progress
     * @return Option<DriverRunContract>
     */
    private function runOf(AgentContract $agent, WorkProgress $progress): Option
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
                __('chat.pages.started_agents.stop'),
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

        return StartedAgentFactWriter::withPlace($agent, $this->drivers->markOf($agent->driver)->label, $account);
    }

    /**
     * Who started it, in words; none once that agent was deleted.
     *
     * @param  Option<string>  $parent
     * @return Option<string>
     */
    private static function originOf(Option $parent = new None()): Option
    {
        return $parent->map(static fn (string $name): string => __('chat.pages.started_agents.started_by', [
            'parent' => $name,
        ]));
    }
}
