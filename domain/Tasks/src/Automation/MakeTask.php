<?php

declare(strict_types=1);

namespace Domain\Tasks\Automation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Attributes\KeyedByName;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationOptionData;
use Domain\Automation\Attributes\ActionKey;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\ChecksActionReach;
use Domain\Automation\Contracts\FillsInInput;
use Domain\Automation\Contracts\LinksReceipts;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\ActionDescriptionData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Dto\Execution;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskChoiceReader;
use Domain\Tasks\Support\TaskProjectFinder;
use Domain\Tasks\Support\TaskReceivers;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Override;

/**
 * Creates the saved task in the automation's chat and keeps a link to the run that created it.
 */
#[ActionKey('tasks.create')]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class MakeTask implements ChecksActionReach, FillsInInput, LinksReceipts
{
    public function __construct(
        private CommandBus $commands,
        private LinkReader $links,
        private TaskChoiceReader $choices,
        private TaskReceivers $receivers,
        private TaskProjectFinder $projects,
        private WorkingProjectReader $workingProjects,
        private Factory $validators,
        private InboxesApi $inboxes,
        private AgentsApi $agents,
    ) {}

    #[Override]
    public function describe(): ActionDescriptionData
    {
        return ActionDescriptionData::from([
            'label' => __('tasks.automation.make'),
            'doneLabel' => __('tasks.automation.made'),
            'assigneeField' => 'holder',
            'icon' => Icon::Todos,
            'outsideLabel' => __('tasks.automation.outside'),
            'joints' => [
                'holder' => __('tasks.automation.for'),
                'project' => __('tasks.automation.in'),
            ],
        ]);
    }

    #[Override]
    public function chatField(): Option
    {
        return new None();
    }

    #[Override]
    public function leavesHome(ActionData $action, string $makerId): bool
    {
        $holder = $action->inputOf('holder')->get();
        $project = $action->inputOf('project')->get();

        return $holder !== $makerId || $this->workingProjects->projectOf($makerId)->select($project)->isEmpty();
    }

    #[Override]
    #[KeyedByName('the name of each input')]
    public function inputFields(): array
    {
        return [
            'title' => true,
            'brief' => false,
            'holder' => true,
            'project' => true,
        ];
    }

    #[Override]
    public function fields(): array
    {
        $holders = array_values(array_filter(
            $this->choices->holders(),
            static fn (CreationOptionData $choice): bool => $choice->value !== TaskReceivers::ANYONE,
        ));

        $projects = array_values(array_filter(
            $this->choices->projects(),
            static fn (CreationOptionData $choice): bool => $choice->value !== ProjectRecords::NO_PROJECT,
        ));

        $title = CreationFieldData::text('title', __('tasks.creation_forms.label.title'), new None());
        $brief = CreationFieldData::multiline('brief', __('tasks.creation_forms.label.brief'), '');
        $holder = CreationFieldData::choice('holder', __('tasks.creation_forms.label.holder'), $holders);
        $project = CreationFieldData::choice('project', __('tasks.creation_forms.label.project'), $projects);

        return [$title, $brief, $holder, $project];
    }

    #[Override]
    public function assertTakes(array $input): void
    {
        MakeTaskData::read($input, $this->validators);
    }

    #[Override]
    public function choose(Actor $actor, RecordReference $place, array $input): array
    {
        if (! $place->isOf(Inbox::class)) {
            throw ValidationException::withMessages(['action.key' => __('tasks.automation.needs_chat')]);
        }

        $data = MakeTaskData::read($input, $this->validators);
        $holder = $this->receivers->named($data->holder)->getOrThrow(TaskRefused::receiverGone());

        $this->receivers->assertMayGet($holder, $actor);

        $projectId = $this->projects->named($data->project)->getOrThrow(TaskRefused::projectGone());

        return $data->withIds($holder->actorId(), $projectId);
    }

    #[Override]
    public function filledIn(Actor $actor, RecordReference $place, array $input): array
    {
        $members = $this->inboxes->findMembers(InboxMemberFilters::inInbox($place->id), new ActorIds());
        $holder = $actor->actorId();

        foreach ($this->agents->findFirst(AgentFilters::forActors($members)->undismissed()) as $agent) {
            $holder = $agent->actorId;
        }

        $input['holder'] ??= $holder;

        foreach ($this->workingProjects->projectOf($holder) as $project) {
            $input['project'] ??= $project;
        }

        return $input;
    }

    #[Override]
    public function perform(Execution $execution): OutcomeData
    {
        $run = $execution->reference();
        $tasks = $this->links->idsLinkedTo($run, Task::class);

        foreach ($tasks as $taskId) {
            $receipt = RecordReference::to(Task::class, $taskId);

            return OutcomeData::completed($receipt);
        }

        $data = MakeTaskData::read($execution->action->input, $this->validators);

        $this->projects->named($data->project)->select($data->project)->getOrThrow(TaskRefused::projectGone());

        $taskData = CreateTaskData::new($data->title, $data->brief, holder: $data->holder, project: $data->project);
        $inboxId = new Some($execution->home->id);
        $task = $this->commands->dispatch(new CreateTaskCommand($taskData, $inboxId));
        $receipt = RecordReference::to(Task::class, $task->id);

        $this->commands->dispatch(new CreateLinkCommand($receipt->toText(), $run->toText()));

        return OutcomeData::completed($receipt);
    }

    #[Override]
    public function receiptAddress(RecordReference $receipt, RecordReference $place): Option
    {
        if (! $receipt->isOf(Task::class) || ! Task::findById($receipt->id)->isDefined()) {
            return new None();
        }

        return new Some(route('tasks.show', $receipt->id));
    }
}
