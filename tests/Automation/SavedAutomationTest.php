<?php

declare(strict_types=1);

namespace Tests\Automation;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\FinishCheck\FinishCheckCommand;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Jobs\PerformCheck;
use Domain\Automation\Jobs\StartDueChecks;
use Domain\Automation\Jobs\StartEventAutomations;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Automation\Tests\Support\MakesAutomations;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

/**
 * Automations saved by an earlier version of the journal run on as before, each once per event.
 */
#[TestSubject(Automation::class)]
final class SavedAutomationTest extends EngineTestCase
{
    use AutomatesChats;
    use MakesAutomations;
    use MakesDrafts;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_saved_time_automation_runs_at_its_time(): void
    {
        $chat = $this->openInbox('Release', $this->actor());
        $rule = $this->sayingOn(self::timeIn('2027-02-01T09:03'), 'Time is up', $chat->id);

        $this->savedAs($rule->id, '{"type":"time","localTime":"2027-02-01T09:03","timezone":"Europe/Amsterdam"}');

        $this->runWhatIsDue();

        $this->assertSame('succeeded', AutomationRun::query()->sole()->status->value);
    }

    public function test_a_saved_word_automation_runs_once_when_its_words_are_said(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Release', $actor);
        $rule = $this->sayingOn(SaidTriggerData::word('ship it'), 'Shipping', $chat->id);

        $this->savedAs($rule->id, '{"type":"said","phrase":"ship it"}');

        $this->domain(InboxesApi::class)->send($chat->id, 'Please SHIP it.');

        $this->assertSame('succeeded', AutomationRun::query()->sole()->status->value);
    }

    public function test_a_saved_task_automation_runs_once_for_a_completed_task(): void
    {
        Bus::fake([StartEventAutomations::class]);

        $chat = $this->inboxWith($this->actor(), $this->newActor());
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new('Finish work')));
        $subject = RecordReference::to(Task::class, $task->id);
        $place = RecordReference::to(Inbox::class, $chat->id);

        $this->dispatch(new CreateLinkCommand($subject->toText(), $place->toText()));

        $rule = $this->sayingOn(new EventTriggerData('tasks.completed'), 'Finished', $chat->id);

        $this->savedAs($rule->id, '{"type":"event","key":"tasks.completed","subject":"'.$subject->toText().'"}');

        $data = UpdateTaskData::fromTaskStatus(TaskStatus::Completed);

        $this->dispatch(new UpdateTaskCommand($task->id, $data));

        foreach (Bus::dispatched(StartEventAutomations::class) as $job) {
            $this->app->call([$job, 'handle']);
            $this->app->call([$job, 'handle']);
        }

        $this->assertSame('succeeded', AutomationRun::query()->sole()->status->value);
    }

    public function test_a_saved_answer_automation_runs_once_for_an_answered_question(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->openInbox('Talk', $user, $agent);

        $this->workInRun($agent, $chat->id);

        $create = new CreateQuestionCommand(CreateQuestionData::new('Which database?', 'Or SQLite.'));
        $question = $this->asActor($agent, fn () => $this->dispatch($create));

        $rule = $this->sayingOn(new EventTriggerData('questions.answered'), 'Answered', $chat->id);

        $this->savedAs($rule->id, '{"type":"event","key":"questions.answered"}');

        Bus::fake([StartEventAutomations::class]);

        $this->dispatch(new AnswerQuestionCommand($question->id, AnswerQuestionData::new('Postgres.')));

        foreach (Bus::dispatched(StartEventAutomations::class) as $job) {
            $this->app->call([$job, 'handle']);
            $this->app->call([$job, 'handle']);
        }

        $this->assertSame('succeeded', AutomationRun::query()->sole()->status->value);
    }

    public function test_a_saved_check_automation_keeps_its_approval_and_runs_when_the_check_fails(): void
    {
        Queue::fake([PerformCheck::class]);

        $this->actor();

        $target = $this->deskOf($this->current()->actor());
        $rule = $this->automationOn(new CheckTriggerData($target, 'npm test', 5), '{output}');
        $approved = $this->approvalOf($rule->id);

        $this->savedAs($rule->id, '{"type":"check","target":"'.$target.'","command":"npm test","everyMinutes":5}');

        $this->assertEquals($approved, $this->approvalOf($rule->id));

        $this->travel(5)->minutes();

        $this->app->call([new StartDueChecks(), 'handle']);

        $stored = $this->stored($rule->id);
        $result = CheckResultData::exited(1, 'failed');
        $attempt = $stored->check_attempt->get();

        $this->dispatch(new FinishCheckCommand($rule->id, $attempt, $stored->edited_version, $result, false));

        $this->assertSame('succeeded', AutomationRun::query()->sole()->status->value);
    }

    public function test_a_saved_incomplete_draft_still_opens_and_says_what_is_left(): void
    {
        $chat = $this->openInbox('Release', $this->actor());
        $place = RecordReference::to(Inbox::class, $chat->id)->toText();
        $draft = $this->draftIn($place);

        $this->savedDraft($draft->id, '{"trigger":{"type":"event","key":"questions.answered"}}');

        $this->get("/automations/{$draft->id}/draft")->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('automation/Draft'));

        $this->assertEquals(
            ['trigger' => [
                'type' => 'event',
                'key' => 'questions.answered',
            ]],
            AutomationDraft::query()->findOrFail($draft->id)->fields,
        );
    }

    /**
     * What is stored of the approval of the automation.
     */
    private function approvalOf(string $automationId): object
    {
        $columns = ['decision', 'approved_at', 'approver_actor_id', 'version'];

        return DB::table('automations')->where('id', $automationId)->first($columns);
    }

    /**
     * @param  string  $automationId
     * @param  string  $trigger
     * @return void
     */
    #[WritesRecords('a trigger as an earlier version of the journal saved it')]
    private function savedAs(string $automationId, string $trigger): void
    {
        DB::table('automations')->where('id', $automationId)->update(['trigger' => $trigger]);
    }

    /**
     * @param  string  $draftId
     * @param  string  $fields
     * @return void
     */
    #[WritesRecords('a draft as an earlier version of the journal saved it')]
    private function savedDraft(string $draftId, string $fields): void
    {
        DB::table('automation_drafts')->where('id', $draftId)->update(['fields' => $fields]);
    }
}
