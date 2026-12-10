<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Search;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Search\Dtos\ExhaustedOutcome;
use App\Deprecated\Search\Dtos\FailedOutcome;
use App\Deprecated\Search\Dtos\HitIdentity;
use App\Deprecated\Search\Dtos\MoreOutcome;
use App\Deprecated\Search\Dtos\RefreshCandidateQuery;
use App\Deprecated\Search\Dtos\ScanningOutcome;
use App\Deprecated\Search\Dtos\SearchBatch;
use App\Deprecated\Search\Dtos\SearchQuery;
use App\Deprecated\Search\Dtos\SearchReader;
use App\Deprecated\Search\Dtos\SearchResult;
use App\Deprecated\Search\Dtos\SearchScope;
use App\Deprecated\Search\Dtos\SearchText;
use App\Deprecated\Search\Dtos\SourcePosition;
use App\Deprecated\Search\Enums\FailureReason;
use App\Deprecated\Search\Enums\ScoreTier;
use App\Deprecated\Search\Enums\SearchSurface;
use App\Deprecated\Search\Exceptions\SearchBatchInvalid;
use App\Deprecated\Search\WorkAllowance;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Validation\ValidationException;
use Tests\Deprecated\TestCase;

/**
 * A batch has exactly one outcome: exhausted and more carry ordered hits, more at least one; scanning and failed
 * carry none; a refreshed batch answers only the candidates it was asked about, and an omitted one is dropped.
 */
final class SearchBatchTest extends TestCase
{
    private const string FIRST_ID = '01ARZ3NDEKTSV4RRFFQ69G5FAA';

    private const string SECOND_ID = '01ARZ3NDEKTSV4RRFFQ69G5FAB';

    public function test_each_outcome_is_the_one_the_batch_was_made_with(): void
    {
        $position = SourcePosition::of(['tier' => 400, 'last_id' => self::FIRST_ID]);

        $this->assertInstanceOf(ExhaustedOutcome::class, SearchBatch::exhausted('v1', [])->outcome);
        $this->assertInstanceOf(MoreOutcome::class, SearchBatch::more('v1', [$this->searchResult()], $position)->outcome);
        $this->assertInstanceOf(ScanningOutcome::class, SearchBatch::scanning('v1', $position)->outcome);
        $this->assertInstanceOf(FailedOutcome::class, SearchBatch::failed(FailureReason::StorageFailed)->outcome);
        $this->assertTrue(SearchBatch::failed(FailureReason::StorageFailed)->hasFailed());
        $this->assertNull(SearchBatch::failed(FailureReason::StorageFailed)->observedVersion);
    }

    public function test_a_scan_keeps_the_position_it_moved_to(): void
    {
        $position = SourcePosition::of(['last_id' => self::SECOND_ID, 'tier' => 400]);
        $outcome = SearchBatch::scanning('v1', $position)->outcome;

        $this->assertInstanceOf(ScanningOutcome::class, $outcome);
        $expected = SourcePosition::of(['tier' => 400, 'last_id' => self::SECOND_ID]);
        $this->assertTrue($outcome->nextWork->equals($expected));
    }

    public function test_more_needs_a_certified_hit(): void
    {
        $this->expectException(SearchBatchInvalid::class);

        SearchBatch::more('v1', [], SourcePosition::of(['tier' => 400]));
    }

    public function test_hits_out_of_order_are_refused(): void
    {
        $this->expectException(ValidationException::class);

        SearchBatch::exhausted('v1', [
            $this->searchResult(self::FIRST_ID, ScoreTier::TitleContains),
            $this->searchResult(self::SECOND_ID, ScoreTier::ExactTitle),
        ]);
    }

    public function test_tied_hits_out_of_identity_order_are_refused(): void
    {
        $this->expectException(ValidationException::class);

        SearchBatch::exhausted('v1', [$this->searchResult(self::SECOND_ID), $this->searchResult(self::FIRST_ID)]);
    }

    public function test_a_repeated_hit_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        SearchBatch::exhausted('v1', [$this->searchResult(), $this->searchResult()]);
    }

    public function test_more_hits_than_a_batch_holds_are_refused(): void
    {
        $this->expectException(ValidationException::class);

        $hits = [];

        for ($number = 0; $number <= SearchQuery::HIT_LIMIT; $number++) {
            $hits[] = $this->searchResult(sprintf('01ARZ3NDEKTSV4RRFFQ69G%04d', $number));
        }

        SearchBatch::exhausted('v1', $hits);
    }

    public function test_a_refresh_replies_what_it_was_requested_and_drops_the_rest(): void
    {
        $kept = new HitIdentity('tasks.task', 'tasks.task', self::FIRST_ID);
        $dropped = new HitIdentity('tasks.task', 'tasks.task', self::SECOND_ID);
        $refresh = $this->searchQuery()->refreshing([$kept, $dropped]);
        $batch = SearchBatch::refreshed('v2', $refresh, [$this->searchResult(self::FIRST_ID)]);

        $this->assertInstanceOf(RefreshCandidateQuery::class, $refresh);
        $this->assertSame([self::FIRST_ID, self::SECOND_ID], $refresh->recordIds());
        $this->assertSame(self::FIRST_ID, $batch->currentMatch($kept)?->reference->id);
        $this->assertNull($batch->currentMatch($dropped));
    }

    public function test_a_refresh_refuses_a_match_it_was_not_requested_for(): void
    {
        $refresh = $this->searchQuery()->refreshing([new HitIdentity('tasks.task', 'tasks.task', self::FIRST_ID)]);

        $this->expectException(SearchBatchInvalid::class);

        SearchBatch::refreshed('v2', $refresh, [$this->searchResult(self::SECOND_ID)]);
    }

    public function test_a_refresh_requests_at_most_a_batch_of_candidates(): void
    {
        $identity = new HitIdentity('tasks.task', 'tasks.task', self::FIRST_ID);
        $candidates = array_fill(0, SearchQuery::HIT_LIMIT + 1, $identity);

        $this->expectException(ValidationException::class);

        $this->searchQuery()->refreshing($candidates);
    }

    private function searchResult(string $id = self::FIRST_ID, ScoreTier $score = ScoreTier::TitlePrefix): SearchResult
    {
        return new SearchResult('Title', 'Snippet', new RecordIdentity('tasks.task', $id), $score);
    }

    private function searchQuery(): SearchQuery
    {
        return new SearchQuery(
            new SearchReader(ActorReference::forAgent(self::FIRST_ID), SearchSurface::AgentTool),
            SearchText::fromInput('driver'),
            SearchScope::everywhere(),
            'tasks.task',
            10,
            WorkAllowance::forBatch(150),
        );
    }
}
