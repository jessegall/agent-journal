<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use Domain\Core\Agents\Commands\ReportStoppedWork\ReportStoppedWorkCommand;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReportStoppedWorkCommand::class)]
final class ReportStoppedWorkTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_run_reports_once_why_it_stopped_and_not_after_the_child_answered(): void
    {
        Queue::fake();

        [, $child, $inboxId, $briefId] = $this->assignedFamily();
        $workId = AgentAssignment::query()->forInbox($inboxId)->sole()->id;
        $runId = Str::ulid()->toBase32();
        $brokenOff = new ReportStoppedWorkCommand($workId, $runId, 'I had to stop.', isInTurn: true);
        $ended = new ReportStoppedWorkCommand($workId, Str::ulid()->toBase32(), 'I ended.', isInTurn: false);

        $this->dispatch($brokenOff);
        $this->dispatch($brokenOff);
        $this->dispatch($ended);

        $answers = $this->domain(InboxesApi::class)->findMessages(
            MessageFilters::inInbox($inboxId)->answering($briefId),
            new MessageHeaders(),
        );

        $this->assertSame([$child->actorId], $answers->pluck('actorId')->all());
        $this->assertDatabaseHas('messages', ['body' => 'I had to stop.', 'replies_to_message_id' => $briefId]);
        $this->assertDatabaseMissing('messages', ['body' => 'I ended.']);
    }

    public function test_the_agent_above_reads_what_to_do_next_and_not_how_much_of_an_account_is_used(): void
    {
        Queue::fake();

        [, , $inboxId, $briefId] = $this->assignedFamily();
        $workId = AgentAssignment::query()->forInbox($inboxId)->sole()->id;
        $words = "Stopped: You've hit your session limit · resets 3pm";

        $this->dispatch(new ReportStoppedWorkCommand($workId, Str::ulid()->toBase32(), $words, isInTurn: true));

        $this->assertDatabaseHas('messages', [
            'body' => __('agents.starts.failure.provider_stopped'),
            'replies_to_message_id' => $briefId,
        ]);

        $this->assertDatabaseMissing('messages', ['body' => $words]);
    }
}
