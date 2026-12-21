<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Listeners\RecordNativeSubagentTurn;
use Domain\Core\Agents\Models\SubagentMessage;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(RecordNativeSubagentTurn::class)]
final class RecordNativeSubagentTurnTest extends EngineTestCase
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

        [$job, $first, $second] = SubagentMessage::query()->oldest('id')->get()->all();

        $this->assertSame(self::RECORDED_TITLE, $job->title->get());
        $this->assertSame(self::RECORDED_WORK, $job->body->get());
        $this->assertSame(['One.', 'Two.'], [$first->body->get(), $second->body->get()]);
        $this->assertSame([SubagentMessageType::Job, SubagentMessageType::Report], [$job->type, $second->type]);
        $this->assertSame([false, true], [$job->is_by_subagent, $second->is_by_subagent]);
    }

    public function test_a_child_whose_run_ended_first_has_an_end_without_a_report(): void
    {
        $runId = $this->runOf($this->host()->actorId, 'claude');

        $this->play($runId, 'claude', 'subagent start');
        $this->travel(6)->minutes();
        $this->dispatch(new EndDriverRunCommand($runId));

        $end = SubagentMessage::query()->latest('id')->firstOrFail();

        $this->assertSame(SubagentMessageType::End, $end->type);
        $this->assertSame(6, $end->minutes);
    }
}
