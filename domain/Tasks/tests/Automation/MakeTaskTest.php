<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Automation;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\RunAutomationNow\RunAutomationNowCommand;
use Domain\Automation\Commands\TryAutomationRunAgain\TryAutomationRunAgainCommand;
use Domain\Automation\Data\ChosenActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Dto\Execution;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Tasks\Automation\MakeTask;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ChatDomain::class)]
#[CoversClass(MakeTask::class)]
#[TestSubject(MakeTask::class)]
final class MakeTaskTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_run_creates_the_chosen_task_and_links_its_chat_and_receipt(): void
    {
        $maker = $this->actor();
        $holder = $this->newActor();
        $chat = $this->inboxWith($maker);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));
        $place = RecordReference::to(Inbox::class, $chat->id);
        $definition = $this->definition($place, [
            'title' => 'Check the release',
            'brief' => 'Record the result.',
            'holder' => $holder->actorId(),
            'project' => $project->id,
        ]);
        $rule = $this->dispatch(new CreateAutomationCommand($definition));
        $command = new RunAutomationNowCommand($rule->id, new RunNowData('test-task'));

        $first = $this->dispatch($command);
        $again = $this->dispatch($command);
        $run = AutomationRun::query()->sole();
        $task = Task::query()->sole();
        $receipt = RecordReference::of($task);
        $links = $this->app->make(LinkReader::class);

        $this->assertSame([$run->id, $run->id], [$first->id, $again->id]);
        $this->assertSame(RunStatus::Succeeded, $run->status);
        $this->assertSame($receipt->toText(), $run->receipt->get());
        $this->assertSame('Check the release', $task->title);
        $this->assertSame('Record the result.', $task->brief->get());
        $this->assertSame($holder->actorId(), $task->holder_actor_id->get());
        $this->assertSame($project->id, $task->project_id->get());
        $this->assertTrue($links->isLinked($receipt, $place));
    }

    public function test_try_again_recovers_the_existing_task_if_the_receipt_was_lost(): void
    {
        $maker = $this->actor();
        $chat = $this->inboxWith($maker);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));
        $place = RecordReference::to(Inbox::class, $chat->id);
        $definition = $this->definition($place, [
            'title' => 'Check the release',
            'holder' => $maker->actorId(),
            'project' => $project->id,
        ]);
        $rule = $this->dispatch(new CreateAutomationCommand($definition));
        $command = new RunAutomationNowCommand($rule->id, new RunNowData('test-retry'));

        Queue::fakeFor(fn () => $this->dispatch($command), [PerformAutomationRun::class]);

        $run = AutomationRun::query()->sole();
        $automation = Automation::query()->findOrFail($rule->id);
        $execution = Execution::ofRun($automation, $run);
        $original = $this->app->make(MakeTask::class)->perform($execution);
        new PerformAutomationRun($run->id)->failed();

        $this->dispatch(new TryAutomationRunAgainCommand($rule->id, $run->id));

        $this->assertDatabaseCount('tasks', 1);
        $this->assertSame($original->receipt, $run->refresh()->receipt->get());
        $this->assertSame(RunStatus::Succeeded, $run->status);
    }

    public function test_the_saved_task_requires_an_explicit_holder_and_project(): void
    {
        $chat = $this->inboxWith($this->actor());
        $place = RecordReference::to(Inbox::class, $chat->id);
        $definition = $this->definition($place, ['title' => 'Check the release']);

        $this->assertThrows(
            fn () => $this->dispatch(new CreateAutomationCommand($definition)),
            ValidationException::class,
        );
        $this->assertDatabaseCount('automations', 0);
    }

    /**
     * The automation definition with the supplied task values.
     *
     * @param  RecordReference  $place
     * @param  array<string, string>  $input
     * @return CreateAutomationData
     */
    private function definition(RecordReference $place, array $input): CreateAutomationData
    {
        $schedule = CarbonImmutable::now()->addHour();
        $trigger = TimeTriggerData::at($schedule, 'Europe/Amsterdam');
        $action = new ChosenActionData('tasks.create', $input);

        return CreateAutomationData::new('Make release task', $place->toText(), $trigger, $action);
    }
}
