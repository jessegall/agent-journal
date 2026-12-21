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
use Domain\Chat\Data\ChatSubagentData;
use Domain\Chat\Data\SubagentFileData;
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
use Illuminate\Support\Collection;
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

        return new ChatSubagentData(
            key: $agent->id,
            name: $agent->name,
            parentName: $parent,
            reader: SubagentReaderData::ofSubagent($agent, $progress, self::originOf($parent), $this->runsOn($agent)),
            stop: $this->stopOf($agent, $progress),
            now: $this->nowOf($progress, $activity, $messages),
            reportHtml: $progress->result->map(SafeMarkdown::htmlOf(...)),
            changedAt: $progress->changedAt,
            work: $progress->work,
            records: $this->work->recordsOf($inboxId, $agent->actorId),
            log: $this->work->logOf($inboxId, $agent->actorId),
            messages: self::linesOf($messages, $agent, $parent),
            activity: $this->activities->linesOf($activity->toolCalls),
            files: self::filesOf($activity),
        );
    }

    /**
     * What it does now, or why it is still; none for one that is finished, or that did nothing yet.
     *
     * @param  SubagentProgress  $progress
     * @param  SubagentActivity  $activity
     * @param  array<string, SubagentMessageContent>  $messages
     * @return Option<SubagentNowData>
     */
    private function nowOf(SubagentProgress $progress, SubagentActivity $activity, array $messages): Option
    {
        if ($progress->isFinished()) {
            return new None();
        }

        if (! $progress->isRunning()) {
            return new Some(SubagentNowData::ofStill($progress->status));
        }

        $text = Option::fromValue(array_last($messages))
            ->filter(static fn (SubagentMessageContent $message): bool => $message->isBySubagent)
            ->flatMap(static fn (SubagentMessageContent $message): Option => $message->text);

        $newest = Option::fromArraysValue($activity->toolCalls, 0);

        return $newest->map(fn (DriverRunToolCall $call): SubagentNowData => $this->activities->nowOf($call, $text));
    }

    /**
     * The way to stop its turn, while it works on one; none for a subagent only its driver can stop.
     *
     * @param  AgentContract  $agent
     * @param  SubagentProgress  $progress
     * @return Option<PageActionData>
     */
    private function stopOf(AgentContract $agent, SubagentProgress $progress): Option
    {
        if ($agent->isNative || ! $progress->isRunning()) {
            return new None();
        }

        return $this->runs->openRunOfActor($agent->actorId)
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

    /**
     * The files it changed, each once with all its lines together.
     *
     * @param  SubagentActivity  $activity
     * @return list<SubagentFileData>
     */
    private static function filesOf(SubagentActivity $activity): array
    {
        $changes = new Collection($activity->fileChanges)->groupBy('path')->values()->all();

        return array_values(SubagentFileData::collect($changes));
    }
}
