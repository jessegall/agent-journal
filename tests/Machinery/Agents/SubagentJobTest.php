<?php

declare(strict_types=1);

namespace Tests\Machinery\Agents;

use App\Agents\Data\AdmittedSubagentPolicy;
use App\Agents\Data\SubagentOutcome;
use App\Agents\Enums\SubagentDeliveryStatus;
use App\Agents\Enums\SubagentOriginType;
use App\Agents\Exceptions\SubagentJobClosed;
use App\Agents\Models\Agent;
use App\Agents\Models\SubagentAssignment;
use App\Agents\Models\SubagentJob;
use App\Agents\Models\SubagentOrigin;
use App\Agents\Models\SubagentWait;
use App\Profiles\Data\DelegationPolicy;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The facts of delegated work: a job ends once with its outcome, a child holds one unresolved job, a wait is released
 * by its origin, and an origin is delivered once.
 */
#[TestsMachinery(SubagentJob::class)]
final class SubagentJobTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_job_ends_once_and_its_child_holds_one_unresolved_job(): void
    {
        [$assignment, $root, $child] = $this->assignment();
        $job = $this->job($assignment, $root, $child);

        // In a savepoint of its own: the refused insert must not end the test's transaction.
        $this->assertThrows(
            fn () => DB::transaction(fn () => $this->job($assignment, $root, $child)),
            QueryException::class,
        );

        $job->settle(SubagentOutcome::reported('report-1'), CarbonImmutable::now());

        $this->assertThrows(
            fn () => $job->settle(SubagentOutcome::reported('report-2'), CarbonImmutable::now()),
            SubagentJobClosed::class,
        );
        $this->assertSame(['report-1', true], [$job->report_message_id, $job->isSettled()]);
        $this->assertInstanceOf(SubagentJob::class, $this->job($assignment, $root, $child));
    }

    public function test_a_wait_is_released_by_its_origin_and_an_origin_is_delivered_once(): void
    {
        [$assignment, $root, $child] = $this->assignment();
        $job = $this->job($assignment, $root, $child);
        $wait = SubagentWait::create($assignment, $assignment->id);
        $origin = SubagentOrigin::create($job, 'brief-1', SubagentOriginType::Brief, 'Read the code.', $job->issuing_session_id);

        $wait->release('release-1');
        $origin->markDelivered();
        $origin->markDelivered();

        $this->assertSame([0, [], 'release-1'], [$wait->revision, $wait->members->jobIds, $wait->release_origin_key]);
        $this->assertSame(SubagentDeliveryStatus::Delivered, $origin->delivery_state);
    }

    /**
     * @return array{SubagentAssignment, Agent, Agent}
     */
    private function assignment(): array
    {
        $root = $this->journal->owner()->createAgent('Main');
        $child = $this->journal->createAgent('Child');
        $assignment = SubagentAssignment::create(
            ActorReference::ofClass(Agent::class, $root->id),
            $root,
            'message-1',
            CarbonImmutable::now()->addHour(),
        );

        return [$assignment, $root, $child];
    }

    private function job(SubagentAssignment $assignment, Agent $root, Agent $child): SubagentJob
    {
        $session = $root->latestSession()->sole();

        return SubagentJob::create(
            $assignment,
            $session,
            $child,
            'inbox-1',
            'brief-1',
            new AdmittedSubagentPolicy('agent', 1, $session->account_id, 'claude', 'haiku', 'low', new DelegationPolicy()),
            CarbonImmutable::now()->addHour(),
        );
    }
}
