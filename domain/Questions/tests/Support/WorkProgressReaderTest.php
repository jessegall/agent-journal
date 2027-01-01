<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Support;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WorkProgressReader;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkProgressReader::class)]
final class WorkProgressReaderTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_child_waiting_for_an_old_question_still_counts_as_working(): void
    {
        Queue::fake();
        $this->actor();
        [, $parent, $inboxId] = $this->assignedFamily();
        $child = $this->agentOn($parent->accountId);
        $inbox = $this->openInbox('Question', [$parent, $child]);
        $digest = hash('sha256', $child->id);
        $receipt = AssignmentReceiptData::new(InboxSubject::of($inboxId), $digest, $digest);
        $command = new AssignAgentCommand($parent->id, $child->id, $inbox->id, 'Ask.', $receipt);
        $this->asActor($parent, fn () => $this->dispatch($command));
        $this->asActor($child, fn (): string => $this->write($inbox->id, 'Report.'));
        $run = $this->workInRun($child, $inbox->id);
        $data = CreateQuestionData::new(title: 'Which?', context: 'Choose.');
        $this->asActor($child, fn () => $this->dispatch(new CreateQuestionCommand($data)));
        $call = HookCall::ofHookType(HookType::StopRequested);
        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));
        $this->dispatch(new EndDriverRunCommand($run->id));
        $this->travel(2)->days();

        $parentModel = Agent::query()->whereKey($parent->id)->get();
        $progress = $this->app->make(WorkProgressReader::class)->progressOf($parentModel);

        $this->assertSame(WorkStatus::Waiting, $progress[$parent->id]->status);
    }
}
