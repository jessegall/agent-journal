<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Jobs\RecordNativeAgentTurn;
use Domain\Core\Agents\Models\WorkMessage;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[CoversClass(RecordNativeAgentTurn::class)]
#[TestSubject(RecordNativeAgentTurn::class)]
final class RecordNativeAgentTurnTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_a_child_has_one_job_and_a_report_each_time_it_stops(): void
    {
        $runId = $this->runOf($this->host()->actorId, 'claude');

        $this->play($runId, 'claude', 'subagent launch');
        $this->play($runId, 'claude', 'subagent start');

        foreach (['One.', 'Two.'] as $report) {
            $this->play($runId, 'claude', 'subagent stop', changes: ['last_assistant_message' => $report]);
            $this->play($runId, 'claude', 'subagent start');
        }

        [$job, $first, $second] = WorkMessage::query()->oldest('id')->get()->all();

        $this->assertSame(self::RECORDED_TITLE, $job->title->get());
        $this->assertSame(self::RECORDED_WORK, $job->body->get());
        $this->assertSame(['One.', 'Two.'], [$first->body->get(), $second->body->get()]);
        $this->assertSame([WorkMessageType::Job, WorkMessageType::Report], [$job->type, $second->type]);
        $this->assertSame([false, true], [$job->is_by_assignee, $second->is_by_assignee]);
    }

    public function test_a_child_whose_run_ended_first_has_an_end_without_a_report(): void
    {
        $runId = $this->runOf($this->host()->actorId, 'claude');

        $this->play($runId, 'claude', 'subagent start');
        $this->dispatch(new EndDriverRunCommand($runId));

        $end = WorkMessage::query()->latest('id')->firstOrFail();

        $this->assertSame(WorkMessageType::End, $end->type);
    }
}
