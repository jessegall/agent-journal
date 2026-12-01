<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Hosts\Data\FailedHostCallData;
use App\Models\Projects\Host;
use App\Projects\Commands\RecordHostCallAnswered\RecordHostCallAnsweredCommand;
use App\Projects\Enums\HostRouteRole;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A host whose calls the journal fails keeps that as typed link evidence with the reason in its diagnostics, which
 * only an answer on the failing route clears; the calls a host reports failed on its own side are kept with it.
 */
#[TestsCommand(RecordHostCallAnsweredCommand::class)]
final class RecordHostCallAnsweredTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['hosts'];

    private const string FAILING_ROUTE = '/host/link-warning-test/failing';

    private const string REASON = 'Maximum execution time of 30 seconds exceeded';

    private const string ANSWERED_ROUTE = '/host/instructions/claim?limit=10&wait=0';

    private const string FAILING_ROUTE_ANSWERED = '/host/link-warning-test/answered';

    /**
     * Whether the failing route still fails; set false, it answers.
     */
    private bool $isFailing = true;

    protected function setUp(): void
    {
        parent::setUp();

        Route::post(self::FAILING_ROUTE, fn () => $this->isFailing ? throw new RuntimeException(self::REASON) : [])
            ->middleware('journal.host:'.HostRouteRole::Shared->value);
        Route::post(self::FAILING_ROUTE_ANSWERED, fn () => [])->middleware(
            'journal.host:'.HostRouteRole::Shared->value,
        );
        Route::post('/host/link-warning-test/records/{record}', fn () => [])->middleware(
            'journal.host:'.HostRouteRole::Shared->value,
        );
    }

    public function test_a_host_failing_past_a_minute_shows_the_reason_and_an_answer_on_that_route_clears_it(): void
    {
        $host = $this->journal->enrolledHost();
        $this->journal->hostCall($host, 'POST', self::FAILING_ROUTE)->assertServerError();
        $this->travel(2)->minutes();

        $failing = Host::query()->findOrFail($host->hostId);

        $this->assertTrue($failing->hasLinkFailureBefore(CarbonImmutable::now()->subMinute()));
        $this->assertSame(self::FAILING_ROUTE, $failing->link_failure?->route);
        $this->assertStringContainsString(self::REASON, (string) $failing->last_failure);

        $this->isFailing = false;
        $this->journal->hostCall($host, 'POST', self::FAILING_ROUTE)->assertSuccessful();

        $this->assertNull(Host::query()->findOrFail($host->hostId)->link_failure);
    }

    public function test_an_answer_on_another_route_leaves_the_failing_route_warned(): void
    {
        $host = $this->journal->enrolledHost();
        $this->journal->hostCall($host, 'POST', self::FAILING_ROUTE)->assertServerError();
        $this->travel(2)->minutes();

        $this->journal->hostCall($host, 'POST', self::ANSWERED_ROUTE)->assertSuccessful();

        $this->assertNotNull(Host::query()->findOrFail($host->hostId)->link_failure);
    }

    public function test_a_failure_on_a_route_that_names_one_record_clears_on_an_answer_for_another_record(): void
    {
        $host = $this->journal->enrolledHost();
        $since = CarbonImmutable::now()->toIso8601String();
        $failed = '/host/link-warning-test/records/01m8h3xety90hj842kd9rpgsq1';
        $reported = [['route' => $failed, 'status' => 500, 'reason' => self::REASON, 'since' => $since]];
        $this->journal->hostCall(
            $host,
            'POST',
            self::FAILING_ROUTE_ANSWERED,
            '{}',
            headers: ['HTTP_X_JOURNAL_FAILED_CALLS' => json_encode($reported, JSON_THROW_ON_ERROR)],
        )->assertSuccessful();
        $this->travel(2)->minutes();
        $this->assertNotNull(Host::query()->findOrFail($host->hostId)->link_failure);

        $this->journal->hostCall($host, 'POST', '/host/link-warning-test/records/01m8hc3dency2hby7hmjhybk01')->assertSuccessful();

        $this->assertNull(Host::query()->findOrFail($host->hostId)->link_failure);
    }

    public function test_a_failure_shorter_than_a_minute_raises_no_warning(): void
    {
        $host = $this->journal->enrolledHost();

        $this->journal->hostCall($host, 'POST', self::FAILING_ROUTE)->assertServerError();

        $cutoff = CarbonImmutable::now()->subMinute();
        $this->assertFalse(Host::query()->findOrFail($host->hostId)->hasLinkFailureBefore($cutoff));
    }

    public function test_a_claim_the_journal_stopped_before_answering_raises_the_warning_when_the_host_reports_it(): void
    {
        $host = $this->journal->enrolledHost();
        $since = CarbonImmutable::now()->toIso8601String();
        $reported = [['route' => '/host/instructions/claim', 'status' => 500, 'reason' => self::REASON, 'since' => $since]];

        $this->journal->hostCall(
            $host,
            'POST',
            self::FAILING_ROUTE_ANSWERED,
            '{}',
            headers: ['HTTP_X_JOURNAL_FAILED_CALLS' => json_encode($reported, JSON_THROW_ON_ERROR)],
        )->assertSuccessful();
        $this->travel(2)->minutes();

        $failing = Host::query()->findOrFail($host->hostId);
        $this->assertTrue($failing->hasLinkFailureBefore(CarbonImmutable::now()->subMinute()));
        $evidence = [$failing->link_failure?->route, $failing->link_failure?->status];
        $this->assertSame(['/host/instructions/claim', 500], $evidence);
        $this->assertStringContainsString(self::REASON, (string) $failing->last_failure);
    }

    public function test_the_calls_a_host_reports_failed_on_its_side_are_kept_with_it(): void
    {
        $host = $this->journal->enrolledHost();
        $reported = [
            [
                'route' => '/host/instructions/claim',
                'status' => 0,
                'reason' => 'connection refused',
                'since' => '2026-11-24T10:00:00Z',
            ],
        ];

        $this->journal->hostCall(
            $host,
            'POST',
            self::ANSWERED_ROUTE,
            '{}',
            headers: ['HTTP_X_JOURNAL_FAILED_CALLS' => json_encode($reported, JSON_THROW_ON_ERROR)],
        )->assertSuccessful();

        $this->assertEquals($reported, Host::query()->findOrFail($host->hostId)->reported_failures?->toArray());
    }

    public function test_a_genuine_failure_keeps_its_first_time_and_only_an_answer_on_its_route_clears_it(): void
    {
        $host = $this->journal->enrolledHost();
        $this->journal->hostCall($host, 'POST', self::FAILING_ROUTE)->assertServerError();
        $first = Host::query()->findOrFail($host->hostId)->link_failure;
        $this->travel(30)->seconds();
        $this->journal->hostCall($host, 'POST', self::FAILING_ROUTE)->assertServerError();
        $this->journal->hostCall($host, 'POST', self::ANSWERED_ROUTE)->assertSuccessful();

        $kept = Host::query()->findOrFail($host->hostId);
        $this->assertSame(
            [self::FAILING_ROUTE, 500, $first?->since->toIso8601String()],
            [$kept->link_failure?->route, $kept->link_failure?->status, $kept->link_failure?->since->toIso8601String()],
        );
        $this->assertTrue($kept->last_answered_at?->gte($first?->since));

        $this->isFailing = false;
        $this->journal->hostCall($host, 'POST', self::FAILING_ROUTE)->assertSuccessful();

        $this->assertNull(Host::query()->findOrFail($host->hostId)->link_failure);
    }

    public function test_a_failure_the_host_reports_is_kept_as_link_evidence_with_its_own_time(): void
    {
        $host = $this->journal->enrolledHost();
        $reported = [
            [
                'route' => '/host/instructions/claim',
                'status' => 500,
                'reason' => 'refused',
                'since' => '2026-11-24T10:00:00Z',
            ],
        ];

        $this->journal->hostCall(
            $host,
            'POST',
            self::FAILING_ROUTE_ANSWERED,
            '{}',
            headers: ['HTTP_X_JOURNAL_FAILED_CALLS' => json_encode($reported, JSON_THROW_ON_ERROR)],
        )->assertSuccessful();

        $failure = Host::query()->findOrFail($host->hostId)->link_failure;
        $this->assertSame(
            ['/host/instructions/claim', 500, '2026-11-24T10:00:00+00:00'],
            [$failure?->route, $failure?->status, $failure?->since->utc()->toIso8601String()],
        );
    }

    public function test_a_reported_call_nothing_answered_is_over_once_its_report_is_answered(): void
    {
        $host = $this->journal->enrolledHost();
        $reported = [
            [
                'route' => '/host/processes/01m8qmg7np6xbrc85f9ajm011e/output',
                'status' => FailedHostCallData::UNANSWERED,
                'reason' => 'connection refused',
                'since' => '2026-11-24T10:00:00Z',
            ],
        ];

        $this->journal->hostCall(
            $host,
            'POST',
            self::FAILING_ROUTE_ANSWERED,
            '{}',
            headers: ['HTTP_X_JOURNAL_FAILED_CALLS' => json_encode($reported, JSON_THROW_ON_ERROR)],
        )->assertSuccessful();

        $answered = Host::query()->findOrFail($host->hostId);
        $this->assertSame([null, null, true], [$answered->link_failure, $answered->failing_since, $answered->isReachable()]);
        $this->assertEquals($reported, $answered->reported_failures?->toArray());
    }

    public function test_a_kept_failure_nothing_answered_ends_on_any_answer(): void
    {
        $host = $this->journal->enrolledHost();
        Host::query()->findOrFail($host->hostId)->recordCallFailure(
            '/host/processes/01m8qmg7np6xbrc85f9ajm011e/output',
            FailedHostCallData::UNANSWERED,
            'connection refused',
            CarbonImmutable::now(),
        );

        $this->journal->hostCall($host, 'POST', self::ANSWERED_ROUTE)->assertSuccessful();

        $answered = Host::query()->findOrFail($host->hostId);
        $this->assertSame([null, null, true], [$answered->link_failure, $answered->failing_since, $answered->isReachable()]);
    }

    public function test_the_candidate_scopes_name_hosts_strictly_past_their_cutoffs(): void
    {
        $host = $this->journal->enrolledHost();
        $this->journal->hostCall($host, 'POST', self::FAILING_ROUTE)->assertServerError();
        $failedAt = Host::query()->findOrFail($host->hostId)->link_failure?->since;

        $atCutoff = Host::query()->linkFailingBefore($failedAt)->pluck('id')->all();
        $pastCutoff = Host::query()->linkFailingBefore($failedAt->addSecond())->pluck('id')->all();

        $this->assertSame([[], [$host->hostId]], [$atCutoff, $pastCutoff]);
        $this->assertTrue(Host::query()->findOrFail($host->hostId)->hasLinkFailureBefore($failedAt->addSecond()));
        $this->assertFalse(Host::query()->findOrFail($host->hostId)->hasLinkFailureBefore($failedAt));
        $contained = Host::query()->containedSilentBefore(CarbonImmutable::now()->addHour())->pluck('id')->all();
        $this->assertSame([], $contained);
    }
}
