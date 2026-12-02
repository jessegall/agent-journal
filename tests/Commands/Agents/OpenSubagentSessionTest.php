<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\OpenSubagentSession\OpenSubagentSessionCommand;
use App\Agents\Data\AdmittedSubagentPolicy;
use App\Bus\Enums\CommandEntry;
use App\Events\Sessions\TurnWorkArrived;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Agents\SubagentAssignment;
use App\Models\Agents\SubagentJob;
use App\Profiles\Data\DelegationPolicy;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A delegated job's child gets one session bound to the job and the parent's session, and its brief is handed to it
 * under the job's own origin; opening it again keeps the same session.
 */
#[TestsCommand(OpenSubagentSessionCommand::class)]
final class OpenSubagentSessionTest extends TestCase
{
    use RefreshHookDatabase;

    private const string BRIEF = 'Read the code and report what you find.';

    public function test_the_child_gets_one_bound_session_and_its_brief(): void
    {
        $job = $this->job();
        Event::fake([TurnWorkArrived::class]);

        $first = $this->open($job);
        $second = $this->open($job);
        $session = AgentSession::findLiveOfJob($job->id);

        $this->assertSame([$first, $first], [$second, $session?->id]);
        $this->assertSame($job->issuing_session_id, $session?->parent_session_id);
        Event::assertDispatched(TurnWorkArrived::class, fn (TurnWorkArrived $work) => $work->originKey === "brief:{$job->id}"
            && $work->prompt === self::BRIEF);
    }

    private function open(SubagentJob $job): string
    {
        return $this->journal->runAsJournal(CommandEntry::DriverWorker, 'session run', new OpenSubagentSessionCommand($job->id));
    }

    private function job(): SubagentJob
    {
        $parent = $this->journal->owner()->installInboxes()->createAgent('Main');
        $child = $this->journal->createAgent('Child');
        $brief = $this->journal->postMessage('Main', $this->journal->inboxCalled('Main'), self::BRIEF);
        $assignment = SubagentAssignment::create(
            ActorReference::ofClass(Agent::class, $parent->id),
            $parent,
            'message-1',
            CarbonImmutable::now()->addHour(),
        );
        $session = $parent->latestSession()->sole();

        return SubagentJob::create(
            $assignment,
            $session,
            $child,
            $brief->inbox_id,
            $brief->id,
            new AdmittedSubagentPolicy('agent', 1, $session->account_id, 'claude', 'haiku', 'low', new DelegationPolicy()),
            CarbonImmutable::now()->addHour(),
        );
    }
}
