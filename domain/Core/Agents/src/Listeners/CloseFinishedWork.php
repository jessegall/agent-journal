<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CloseWorkScope\CloseWorkScopeCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Domain\Core\Inboxes\Events\MessageCreated;

/**
 * Closes the period of a subagent's work once its report is there and nothing of it goes on, so what its agent asks
 * next begins a new one.
 */
final readonly class CloseFinishedWork
{
    public function __construct(
        private CommandBus $commands,
        private DriverRunStore $runs,
        private SubagentProgressReader $progress,
    ) {}

    /**
     * Closes the period of the subagent's newest run in the inbox when the subagent finished there: with its last
     * words, or with the end of the run it wrote them in.
     */
    public function handle(DriverRunEnded|MessageCreated $event): void
    {
        foreach (self::workOf($event)->filter($this->isFinished(...)) as $work) {
            $run = $this->runs->newestRunOf($work->child_actor_id, InboxSubject::of($work->inbox_id));

            foreach ($run->flatMap(static fn (DriverRun $newest): Option => $newest->work_scope_id) as $workScopeId) {
                $this->commands->dispatch(new CloseWorkScopeCommand($workScopeId));
            }
        }
    }

    /**
     * The work the event is about: the subagent's own words or its own run in the inbox of the work.
     *
     * @param  DriverRunEnded|MessageCreated  $event
     * @return Option<AgentAssignment>
     */
    private static function workOf(DriverRunEnded|MessageCreated $event): Option
    {
        if ($event instanceof MessageCreated) {
            return AgentAssignment::query()
                ->forInbox($event->inboxId)
                ->forChildActor((string) $event->writerId)
                ->option();
        }

        return InboxSubject::inboxIdOf($event->subject)->flatMap(
            static fn (string $inboxId): Option => AgentAssignment::query()
                ->forInbox($inboxId)
                ->forChildActor($event->actorId)
                ->option(),
        );
    }

    /**
     * Whether the subagent reported on the work and neither works nor waits any more.
     */
    private function isFinished(AgentAssignment $work): bool
    {
        $progress = $this->progress->progressOf($work->child()->get());

        return Option::fromArraysValue($progress, $work->child_id)
            ->filter(static fn (SubagentProgress $found): bool => $found->status->is(SubagentStatus::Finished))
            ->isDefined();
    }
}
