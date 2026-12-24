<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Http\Data\DialogReferenceData;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Domain\Tasks\Commands\ChooseTaskProjects\ChooseTaskProjectsCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\MoveTask\MoveTaskCommand;
use Domain\Tasks\Commands\UndoTaskProjects\UndoTaskProjectsCommand;
use Domain\Tasks\Data\ChooseTaskProjectsData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\MoveTaskData;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Http\Dialogs\ChooseTaskProjectsDialog;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskProjectChoice;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ChooseTaskProjectsCommand::class)]
final class ChooseTaskProjectsTest extends EngineTestCase
{
    use SeedsNativeHosts;
    use StartsTerminalChats;

    public function test_the_dialog_proposes_only_the_project_the_maker_certainly_worked_in(): void
    {
        $user = $this->actor();
        [$agent, $checkout] = $this->hostWithCheckout();

        $before = $this->oldTask($agent, 'Made before the agent had a folder');

        $this->travel(1)->minutes();

        $run = $this->mountedRunOf($agent, 'claude');
        $inside = $this->oldTask($agent, 'Made in the folder');

        $this->dispatch(new EndDriverRunCommand($run));

        $this->travel(1)->minutes();

        $after = $this->oldTask($agent, 'Made after the run');
        $own = $this->oldTask($user, 'Made by the user');

        $this->assertDialog('/tasks', DialogReferenceData::to(
            ChooseTaskProjectsDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.fields.0.name', 'proposed')
            ->where('dialog.fields.0.chosen', [$inside->id])
            ->where('dialog.fields.0.options.0.group', $checkout->project->name)
            ->where('dialog.fields.1.value', ChooseTaskProjectsData::LATER)
            ->where('dialog.fields.2.chosen', [$own->id, $after->id, $before->id]));
    }

    public function test_an_agent_in_a_terminal_worked_in_the_project_of_its_chat(): void
    {
        Bus::fake();

        $chat = TerminalChat::query()->forRun($this->startedChat()->id)->firstOrFail();
        $task = $this->oldTask($this->current()->actor(), 'Made in a terminal');

        Task::query()->whereKey($task->id)->update(['actor_id' => $chat->agent_actor_id]);

        $this->dispatch(new ChooseTaskProjectsCommand(ChooseTaskProjectsData::new([$task->id])));

        $this->assertSame($chat->project_id, $task->refresh()->project_id->getOrElse(null));
    }

    public function test_what_was_chosen_shows_on_the_page_and_undo_skips_a_task_that_moved_since(): void
    {
        $user = $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));
        $kept = $this->oldTask($user, 'Stays there');
        $moved = $this->oldTask($user, 'Moves away and back');
        $left = $this->oldTask($user, 'Left for later');

        $this->assertLine(0, '3 tasks can get a project');

        $data = ChooseTaskProjectsData::new(project: $project->id, others: [$kept->id, $moved->id]);

        $this->dispatch(new ChooseTaskProjectsCommand($data));

        $this->assertSame($project->id, $kept->refresh()->project_id->getOrElse(null));
        $this->assertLine(0, '1 task can get a project');
        $this->assertLine(1, '2 tasks got their project');

        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.menu.actions.0.label', 'Choose projects')
            ->where('frame.actions.menu.actions.1.label', 'Undo the projects of 2 tasks'));

        $this->dispatch(new MoveTaskCommand($moved->id, MoveTaskData::new('none')));
        $this->dispatch(new MoveTaskCommand($moved->id, MoveTaskData::new($project->id)));
        $this->dispatch(new UndoTaskProjectsCommand(TaskProjectChoice::query()->sole()->id));

        $this->assertSame(TaskPlace::Unknown, $kept->refresh()->place);
        $this->assertTrue($kept->project_id->isEmpty());
        $this->assertSame($project->id, $moved->refresh()->project_id->getOrElse(null));
        $this->assertSame(TaskPlace::Unknown, $left->refresh()->place);
        $this->assertSame(0, TaskProjectChoice::query()->count());
    }

    public function test_a_task_that_got_its_project_in_between_is_skipped_and_an_agent_cannot_choose(): void
    {
        $user = $this->actor();
        $task = $this->oldTask($user, 'Moved by hand');

        $this->dispatch(new MoveTaskCommand($task->id, MoveTaskData::new('none')));

        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));
        $choice = new ChooseTaskProjectsCommand(
            ChooseTaskProjectsData::new(project: $project->id, others: [$task->id]),
        );

        $this->dispatch($choice);

        $this->assertTrue($task->refresh()->project_id->isEmpty());
        $this->assertSame(0, TaskProjectChoice::query()->count());

        $this->expectException(TaskRefused::class);

        $this->asActor($this->agentActor(), fn (): mixed => $this->dispatch($choice));
    }

    public function test_after_thirty_days_a_choice_can_no_longer_be_undone_and_is_forgotten(): void
    {
        $user = $this->actor();
        $first = $this->oldTask($user, 'First');
        $second = $this->oldTask($user, 'Second');

        $this->dispatch(
            new ChooseTaskProjectsCommand(ChooseTaskProjectsData::new(project: 'none', others: [$first->id])),
        );

        $this->travel(31)->days();

        $this->dispatch(
            new ChooseTaskProjectsCommand(ChooseTaskProjectsData::new(project: 'none', others: [$second->id])),
        );

        $this->assertSame([$second->id], array_keys(TaskProjectChoice::query()->sole()->task_changes));
    }

    /**
     * A task from before tasks had a project.
     */
    private function oldTask(Actor $maker, string $title): Task
    {
        $data = CreateTaskData::new(title: $title);
        $made = $this->asActor($maker, fn (): mixed => $this->dispatch(new CreateTaskCommand($data)));

        Task::query()->whereKey($made->id)->update([
            'project_id' => null,
            'place' => TaskPlace::Unknown,
        ]);

        return Task::query()->findOrFail($made->id);
    }

    /**
     * @return void
     */
    private function assertLine(int $position, string $text): void
    {
        $this->get('/tasks')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.sections.0.title', 'Projects of older tasks')
            ->where("landing.sections.0.lines.{$position}.text", $text));
    }
}
