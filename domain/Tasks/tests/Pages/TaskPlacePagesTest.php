<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\ModelSearch;
use App\Http\Data\DialogReferenceData;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Resources\ProjectResource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Http\Dialogs\GiveTaskDialog;
use Domain\Tasks\Http\Dialogs\MoveTaskDialog;
use Domain\Tasks\Http\Pages\ProjectTasksPage;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ProjectTasksPage::class)]
final class TaskPlacePagesTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsTerminalChats;

    public function test_a_task_shows_who_has_it_and_its_project_each_as_a_link(): void
    {
        [, $agent, $project] = $this->place();
        $task = $this->task('Fix the socket', $agent->actorId, $project->id);

        $this->get(route('tasks.show', $task->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.meta', "Task WEB-{$task->number}")
            ->where('reader.fields.2.label', 'Assignee')
            ->where('reader.fields.2.value', $agent->name)
            ->where('reader.fields.2.href', route('agents.show', $agent->id))
            ->where('reader.fields.3.value', 'Website')
            ->where('reader.fields.3.href', route('projects.show', $project->id)));
    }

    public function test_an_open_task_of_an_agent_whose_terminal_is_closed_says_that_it_waits(): void
    {
        Bus::fake();

        $chat = TerminalChat::query()->forRun($this->startedChat()->id)->firstOrFail();
        $task = $this->task('Fix the socket', $chat->agent_actor_id, 'none');
        $address = route('tasks.show', $task->id);

        $this->dispatch(new RecordActorPresenceCommand($chat->agent_actor_id));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page->missing('reader.subtitle'));

        $this->dispatch(new DisconnectTerminalChatCommand($chat->id));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.subtitle', 'Waiting for its terminal'));
    }

    public function test_the_list_is_narrowed_to_a_holder_and_a_project(): void
    {
        [$user, $agent, $project] = $this->place();

        $own = $this->task('Of the user', $user->actorId(), 'none');
        $given = $this->task('Of the agent', $agent->actorId, $project->id);
        $free = $this->task('Of nobody', 'anyone', $project->id);
        $lost = $this->task('Of somebody gone', $agent->actorId, 'none');

        Task::query()->whereKey($lost->id)->update([
            'holder_actor_id' => null,
            'holding' => TaskHolding::Lost,
        ]);

        $this->assertListed('holder='.$user->actorId(), $own);
        $this->assertListed("holder={$agent->actorId}", $given);
        $this->assertListed('holder=anyone', $free);
        $this->assertListed('holder=needed', $lost);
        $this->assertListed('project=none', $lost, $own);
        $this->assertListed("project={$project->id}&holder=anyone", $free);

        $this->get("/tasks?holder=anyone&project={$project->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters.groups.0.title', 'Assignee')
            ->where('filters.groups.0.choices.2.isCurrent', true)
            ->where('filters.groups.1.choices.2.label', 'Website')
            ->where('filters.groups.1.choices.2.isCurrent', true)
            ->where('landing.sections.0.title', 'Needs an assignee'));

        $this->get(route('tasks.project', $project->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 2)
            ->has('filters.groups', 1)
            ->where('breadcrumbs.1.href', route('projects.show', $project->id))
            ->where('frame.forms.0.fields.4.value', $project->id));

        $this->get(route('tasks.actor', $agent->actorId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('frame.forms.0.fields.3.value', $agent->actorId));
    }

    public function test_the_list_loads_project_labels_together(): void
    {
        [, , $website] = $this->place();
        $archive = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Archive')));
        $first = $this->task('First', 'anyone', $website->id);
        $second = $this->task('Second', 'anyone', $archive->id);
        $third = $this->task('Third', 'anyone', $website->id);
        $none = $this->task('No project', 'anyone', 'none');

        DB::enableQueryLog();

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', "Task {$none->number} · No project")
            ->where('results.items.1.label', "Task {$website->shortName}-{$third->number} · Third")
            ->where('results.items.2.label', "Task {$archive->shortName}-{$second->number} · Second")
            ->where('results.items.3.label', "Task {$website->shortName}-{$first->number} · First"));

        $projectReads = array_filter(
            DB::getQueryLog(),
            static fn (array $query): bool => str_starts_with(
                $query['query'],
                'select "id", "name", "short_name" from "projects"',
            ),
        );

        // Read for all tasks at once: for their labels and for the choices the page offers.
        $this->assertCount(4, $projectReads);
    }

    public function test_the_dialogs_offer_who_can_have_the_task_and_where_it_can_go(): void
    {
        [$user, $agent, $project] = $this->place();
        [, $subagent] = $this->assignedFamily();
        $task = $this->task('Fix the socket', $agent->actorId, $project->id);

        $offers = static fn ($options): bool => $options->contains('value', $agent->actorId)
            && ! $options->contains('value', $subagent->actorId);

        $address = route('tasks.show', $task->id);
        $give = DialogReferenceData::forRecord(GiveTaskDialog::class, $task->id);
        $move = DialogReferenceData::forRecord(MoveTaskDialog::class, $task->id);

        $this->assertDialog($address, $give, fn (AssertableInertia $page) => $page
            ->where('dialog.title', "Assign task WEB-{$task->number}")
            ->where('dialog.fields.0.value', $agent->actorId)
            ->where('dialog.fields.0.options.0.value', $user->actorId())
            ->where('dialog.fields.0.options.1.value', 'anyone')
            ->where('dialog.fields.0.options', $offers));

        $this->assertDialog($address, $move, fn (AssertableInertia $page) => $page
            ->where('dialog.fields.0.value', $project->id)
            ->where('dialog.fields.0.options.0.value', 'none')
            ->where('dialog.fields.0.options.1.value', $project->id));
    }

    public function test_a_project_offers_its_tasks_and_says_how_many_there_are(): void
    {
        [$user, , $project] = $this->place();

        $task = $this->task('Fix the socket', 'anyone', $project->id);

        $request = new MenuRequest(RecordMenu::KEY, "project:{$project->id}", $user);
        $groups = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];
        $tasks = array_find($groups, static fn (array $group): bool => $group['key'] === 'tasks');

        $this->assertSame(route('tasks.project', $project->id), $tasks['items'][0]['action']['page']['href']);

        $this->get(route('projects.show', $project->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections.fields.1.value', 'WEB')
            ->where('sections.fields.4.label', 'Tasks')
            ->where('sections.fields.4.value', '1 open · 1 total'));

        $this->get(route('tasks.project', $project->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $task->id));
    }

    public function test_a_task_is_found_by_its_number_and_copied_as_a_chat_names_it(): void
    {
        [$user, , $project] = $this->place();

        $task = $this->task('Fix the socket', 'anyone', $project->id);

        $this->task('Write the docs', 'anyone', $project->id);

        $this->assertListed('search='.$task->number, $task);
        $this->assertListed('search='.urlencode("#{$task->number}"), $task);
        $this->assertListed('search='.urlencode("task {$task->number}"), $task);
        $this->assertListed("search=WEB-{$task->number}");

        $hits = $this->app->make(ModelSearch::class, [
            'model' => Task::class,
            'attributes' => ['title', 'brief'],
        ])->find(new SearchQuery("task {$task->number}", 5, viewer: new Some($user)));

        $this->assertSame(["WEB-{$task->number} Fix the socket"], array_column($hits, 'title'));

        $request = new MenuRequest(RecordMenu::KEY, "task:{$task->id}", $user);
        $groups = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];
        $reference = array_find($groups, static fn (array $group): bool => $group['key'] === 'reference');

        $this->assertSame("task {$task->number}", $reference['items'][0]['action']['text']);
    }

    /**
     * The signed-in user, an agent and a project.
     *
     * @return array{Actor, AgentResource, ProjectResource}
     */
    private function place(): array
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));

        return [$user, $agent, $project];
    }

    /**
     * @param  string  $title
     * @param  string  $holder
     * @param  string  $project
     * @return TaskResource
     */
    private function task(string $title, string $holder, string $project): TaskResource
    {
        $data = CreateTaskData::new(title: $title, holder: $holder, project: $project);

        return $this->dispatch(new CreateTaskCommand($data));
    }

    /**
     * The list of the address holds these tasks, in this order, and no other.
     */
    private function assertListed(string $query, TaskResource ...$tasks): void
    {
        $this->get("/tasks?{$query}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', count($tasks))
            ->where('results.items', fn ($items): bool => $items->pluck('key')->all() === array_column($tasks, 'id')));
    }
}
