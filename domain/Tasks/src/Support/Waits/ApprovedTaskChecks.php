<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use Carbon\CarbonImmutable;
use Domain\Automation\AutomationDomain;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Commands\DecideAutomationReach\DecideAutomationReachCommand;
use Domain\Automation\Contracts\AutomationApi;
use Domain\Automation\Contracts\AutomationContract;
use Domain\Automation\Contracts\ChecksAutomationPermission;
use Domain\Automation\Contracts\RunsReadOnly;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\Limit;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Agents\OwnerActorIds;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Models\Project;
use Domain\Tasks\Contracts\ApprovedTaskCheck;
use Domain\Tasks\Dto\PlannedWait;
use Domain\Tasks\Dto\TaskUserStep;
use Domain\Tasks\Dto\TaskWaitTarget;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Resources\TaskResource;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * Runs the check an agent asked for as an automation, so it waits for the approval of a user.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class ApprovedTaskChecks implements ApprovedTaskCheck
{
    /**
     * The key of the action that opens the task once the command passes.
     */
    public const string ACTION = 'tasks.open_on_check';

    /**
     * How often the command runs.
     */
    public const int MINUTES = 5;

    /**
     * How long a check stays before it ends by itself.
     */
    public const int DAYS_LIMIT = 7;

    /**
     * How many runs that could not happen in a row make the task say why.
     */
    public const int UNRUN_LIMIT = 3;

    public function __construct(
        private Journal $journal,
        private AutomationApi $automations,
        private AgentsApi $agents,
        private CurrentInbox $inbox,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function type(): string
    {
        return TaskWaitTypes::APPROVED_CHECK;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(Actor $actor, string $subjectId): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function choices(Actor $actor): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function targets(array $subjectIds): array
    {
        $targets = [];

        foreach ($this->automations->findMany(AutomationFilters::all()->only(...$subjectIds)) as $automation) {
            $targets[$automation->id] = $this->targetOf($automation);
        }

        return $targets;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitingForUser(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function request(Actor $actor, TaskResource $task, string $command): PlannedWait
    {
        $projectId = $task->projectId->getOrThrow(TaskRefused::checkNeedsProject());
        $target = RecordReference::to(Project::class, $projectId);

        foreach ($this->keptFor($actor, $task->id, $target->toText(), $command) as $kept) {
            return $this->waitFor($kept, $command);
        }

        $this->assertMayRun($actor->actorId(), $command);
        $this->assertCanRunReadOnly($target);

        $inboxId = $this->approvalChatOf($actor)->getOrThrow(TaskRefused::checkNeedsChat());

        $automation = $this->automations->createCheck(
            __('tasks.waits.approval.title', ['number' => $task->number]),
            RecordReference::to(Inbox::class, $inboxId)->toText(),
            $target->toText(),
            $command,
            self::MINUTES,
            self::ACTION,
            ['task' => $task->id],
            Limit::Once,
        );

        return $this->waitFor($automation, $command);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function end(array $subjectIds): void
    {
        foreach ($this->automations->findMany(AutomationFilters::all()->only(...$subjectIds)) as $automation) {
            if ($automation->status->isNot(AutomationStatus::Done)) {
                $this->automations->delete($automation->id);
            }
        }
    }

    /**
     * Why each check among the waits is to stop, by the id of its wait; one that goes on is left out.
     *
     * @param  Collection<int, TaskWait>  $waits
     * @return array<string, string>
     */
    public function endingsOf(Collection $waits): array
    {
        $subjectIds = array_values(array_map(strval(...), $waits->pluck('subject_id')->all()));
        $actorIds = array_values(array_map(strval(...), $waits->pluck('actor_id')->all()));
        $automations = $this->automations->findManyById($subjectIds);
        $agents = $this->agents->findMany(AgentFilters::forActors($actorIds)->undismissed());
        $presentIds = array_column($agents->all(), 'actorId');
        $reasons = [];

        foreach ($waits as $wait) {
            $automation = Option::fromValue($automations->get($wait->subject_id));

            if ($automation->filter(self::isPastItsWeek(...))->isDefined()) {
                $reasons[$wait->id] = __('tasks.waits.approval.ended_after_week');
            } elseif (! in_array($wait->actor_id, $presentIds, true)) {
                $reasons[$wait->id] = __('tasks.waits.approval.ended_agent_gone');
            } elseif ($this->isRefused($wait)) {
                $reasons[$wait->id] = __('tasks.waits.approval.ended_not_allowed');
            }
        }

        return $reasons;
    }

    /**
     * Whether a blocked task still waits for exactly this command, in its project, as often as was approved.
     */
    public function isStillWanted(string $automationId, string $makerId, CheckTriggerData $check): bool
    {
        $tasks = Task::query()->awaiting($this->type(), $automationId)->with('waits')->get();

        foreach ($tasks as $task) {
            $waits = $task->unmetWaits()->where('type', $this->type())->where('subject_id', $automationId);

            foreach ($waits as $wait) {
                return $task->status->is(TaskStatus::Blocked)
                    && $wait->actor_id === $makerId
                    && $wait->value->select($check->command)->isDefined()
                    && $check->everyMinutes === self::MINUTES
                    && $task->project_id->select($check->targetReference()->id)->isDefined()
                    && $this->endingsOf(new Collection([$wait])) === [];
            }
        }

        return false;
    }

    /**
     * The line the task says for the check, such as that it needs approval.
     */
    public function lineOf(AutomationContract $automation): string
    {
        if ($automation->awaitsDecision) {
            return __('tasks.waits.approval.needed');
        }

        if (! $automation->permitsWork) {
            return __('tasks.waits.approval.declined');
        }

        foreach ($automation->checkState as $state) {
            if ($state->unrunCount >= self::UNRUN_LIMIT) {
                return __('tasks.waits.check.problem', ['reason' => $state->result->ending()]);
            }
        }

        if ($automation->status->is(AutomationStatus::Off)) {
            return __('tasks.waits.approval.off');
        }

        return __('tasks.waits.check.line');
    }

    /**
     * Whether a week passed since a user approved the check, or since it was made while none did.
     */
    private static function isPastItsWeek(AutomationContract $automation): bool
    {
        $since = $automation->approvedAt->map(CarbonImmutable::parse(...))
            ->getOrElse($automation->createdAt->toImmutable());

        return $since->lessThan(CarbonImmutable::now()->subDays(self::DAYS_LIMIT));
    }

    /**
     * The automation as what the task waits for, with the button that approves it while a user has to.
     */
    private function targetOf(AutomationContract $automation): TaskWaitTarget
    {
        $line = $this->lineOf($automation);
        $step = new None();

        if ($automation->awaitsDecision) {
            foreach ($automation->trigger->check() as $check) {
                $address = ReaderActionAddress::of(DecideAutomationReachCommand::class, $automation->id, [
                    'version' => $automation->version,
                    'approved' => true,
                ]);

                $footnote = __('tasks.waits.approval.about', [
                    'project' => $this->projectNameOf($check),
                    'minutes' => $check->everyMinutes,
                ]);

                $step = new Some(new TaskUserStep(
                    __('tasks.waits.approval.approve'),
                    __('tasks.waits.approval.scripts_change'),
                    new Some($address),
                    new Some($check->command),
                    new Some($footnote),
                    new Some(
                        $this->agents->findMany(AgentFilters::forActors($automation->actorId), new OwnerActorIds()),
                    ),
                ));
            }
        }

        return new TaskWaitTarget($automation->id, $line, __('tasks.waits.check_passed'), false, userStep: $step);
    }

    /**
     * The name of the project the command runs in.
     */
    private function projectNameOf(CheckTriggerData $check): string
    {
        $target = $check->targetReference();

        foreach ($this->runners() as $runner) {
            foreach ($runner->nameOf($target) as $name) {
                return $name;
            }
        }

        return __('tasks.waits.approval.project_gone');
    }

    /**
     * The wait for what was asked for, which needs a user until they approved it.
     */
    private function waitFor(AutomationContract $automation, string $command): PlannedWait
    {
        $needsUser = ! $automation->permitsWork;

        return new PlannedWait($this->type(), $automation->id, new Some($command), needsUser: $needsUser);
    }

    /**
     * The check the task waits for already, when the same agent asked for the same command in the same project.
     *
     * @param  Actor  $actor
     * @param  string  $taskId
     * @param  string  $target
     * @param  string  $command
     * @return Option<AutomationContract>
     */
    private function keptFor(Actor $actor, string $taskId, string $target, string $command): Option
    {
        foreach (Task::findById($taskId) as $task) {
            $waits = $task->unmetWaits()->where('type', $this->type());

            foreach ($waits as $wait) {
                $automation = $this->automations->findById($wait->subject_id);

                foreach ($automation as $found) {
                    foreach ($found->trigger->check() as $check) {
                        $isSame = $check->runs($target, $command) && $check->everyMinutes === self::MINUTES;

                        if ($isSame && $found->actorId === $actor->actorId() && ! self::isPastItsWeek($found)) {
                            return new Some($found);
                        }
                    }
                }
            }
        }

        return new None();
    }

    /**
     * A chat the agent is in where its user can approve, the one it works in first; none when they share no such chat.
     *
     * @param  Actor  $agent
     * @return Option<string>
     */
    private function approvalChatOf(Actor $agent): Option
    {
        $current = [...$this->inbox->id()];
        $owners = $this->agents->findMany(AgentFilters::forActors($agent->actorId()), new OwnerActorIds());

        foreach ($owners as $ownerId) {
            $filters = InboxFilters::writableBy($this->actors->actorOf($ownerId))
                ->alsoWith($agent)
                ->prioritizingIds($current);

            foreach ($this->inboxes->findFirst($filters) as $chat) {
                return new Some($chat->id);
            }
        }

        return new None();
    }

    /**
     * Whether the profile of who asked for the wait refuses its command now.
     */
    private function isRefused(TaskWait $wait): bool
    {
        foreach ($wait->value as $command) {
            return $this->refusalOf($wait->actor_id, $command)->isDefined();
        }

        return false;
    }

    /**
     * Refuses a command the profile of the asking agent does not let it run unattended.
     */
    private function assertMayRun(string $actorId, string $command): void
    {
        foreach ($this->refusalOf($actorId, $command) as $reason) {
            throw TaskRefused::checkNotAllowed($reason);
        }
    }

    /**
     * Why the rules of the actor's profile refuse the command; none when they allow it.
     *
     * @param  string  $actorId
     * @param  string  $command
     * @return Option<string>
     */
    private function refusalOf(string $actorId, string $command): Option
    {
        $checks = $this->journal->extensions()->implementing(ChecksAutomationPermission::class)->make();

        foreach ($checks as $check) {
            if (! $check->allows($actorId, 'automations_create')) {
                return new Some(__('tasks.refused.check_needs_automations'));
            }

            foreach ($check->refusalOfCommand($actorId, $command) as $refusal) {
                return new Some($refusal);
            }
        }

        return new None();
    }

    /**
     * Refuses a project whose folder cannot be given to a command read only.
     */
    private function assertCanRunReadOnly(RecordReference $target): void
    {
        foreach ($this->runners() as $runner) {
            if ($runner->serves($target) && $runner->canRunReadOnly($target)) {
                return;
            }
        }

        throw TaskRefused::checkOnServerOnly();
    }

    /**
     * What runs check commands.
     *
     * @return list<RunsReadOnly>
     */
    private function runners(): array
    {
        return $this->journal->extensions()->implementing(RunsReadOnly::class)->make();
    }
}
