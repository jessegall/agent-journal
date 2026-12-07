<?php

declare(strict_types=1);

namespace App\Search;

use App\Records\Contracts\RecordRepository;
use App\Search\Contracts\RecordSearch as RecordSearchContract;
use App\Search\Data\EmittedHit;
use App\Search\Dtos\BufferedHit;
use App\Search\Dtos\DeclaredSearchable;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchOutput;
use App\Search\Dtos\SearchOwner;
use App\Search\Dtos\SearchPosition;
use App\Search\Dtos\SearchQuery;
use App\Search\Dtos\SearchReader;
use App\Search\Dtos\SearchRequest;
use App\Search\Dtos\SearchResult;
use App\Search\Dtos\SearchScope;
use App\Search\Enums\ScoreTier;
use App\Search\Enums\SearchStatus;
use App\Search\Exceptions\SearchBatchInvalid;
use App\Search\Exceptions\SearchHandleRefused;
use App\Search\Exceptions\SearchRequestInvalid;
use App\Search\Exceptions\SearchRestartRequired;
use App\Search\Exceptions\SearchStateFull;
use App\Search\Exceptions\SearchValueInvalid;
use App\Search\Exceptions\StatementTimedOut;
use App\Search\Exceptions\WorkBudgetSpent;
use App\Search\Stored\Data\StoredSearchHit;
use App\Search\Stored\Data\StoredSearchPage;
use App\Search\Stored\Data\StoredSearchProgress;
use App\Support\Data\RecordIdentity;
use Illuminate\Contracts\Container\Container;

/**
 * Runs one search across the sources a reader may search: a complete reference is answered by the one source that
 * recognizes it; otherwise each source gives certified hits within its deadline, merged into one order by tier and
 * identity. Held hits are rechecked before they are shown.
 */
final readonly class RecordSearch implements RecordSearchContract
{
    public const int SOURCE_MILLISECONDS = 150;

    public const int CALL_MILLISECONDS = 1000;

    /**
     * The fewest batches one call may ask of its sources together.
     */
    public const int BATCH_LIMIT = 8;

    /**
     * The batches a call may ask of each source once there are more sources than the floor covers twice: a source with
     * nothing to find needs a batch per tier to prove it, so a broad search over many sources would otherwise end
     * every first call before the later sources could certify a head.
     */
    public const int BATCHES_PER_SOURCE = 2;

    public const int RESPONSE_BYTE_LIMIT = 49_152;

    private const string SOURCE_STALLED = 'A source did not answer in time; search one of the other sources instead.';

    private const string LIMIT_REACHED = 'The search reached its work limit before it found more; search again with other words.';

    public const int STALL_LIMIT = 2;

    public const int IDLE_CALL_LIMIT = 16;

    public function __construct(
        private SearchSourceCatalogue $eligibility,
        private SearchStateStore $states,
        private RecordRepository $records,
        private SearchDiagnosticWriter $diagnostics,
        private Container $container,
    ) {}

    /**
     * @throws SearchHandleRefused
     * @throws SearchRequestInvalid
     * @throws SearchStateFull
     */
    public function search(SearchOwner $owner, SearchReader $reader, SearchRequest $request): SearchOutput
    {
        if ($request->continues()) {
            return $this->resume($owner, $reader, $request->continuationHandle());
        }

        return $this->start($owner, $reader, $request);
    }

    /**
     * @throws SearchStateFull
     */
    private function start(SearchOwner $owner, SearchReader $reader, SearchRequest $request): SearchOutput
    {
        $scope = $this->eligibility->scopeOf($reader, $request);

        if (! $scope->output->canSearch()) {
            return SearchOutput::forScope($scope);
        }

        $within = $scope->searchScope()->within;
        $sources = $this->sourcesFor($reader, $scope->searchScope());

        if ($this->hasNoSearchableRequest($sources, $request)) {
            return SearchOutput::noSources();
        }

        $progress = SearchProgress::starting($request->words, $within, $request->limit, array_keys($sources));
        $progress->calls++;
        $meter = new SearchCallMeter();
        $deadline = self::deadline();
        $fresh = [];
        $recognizing = $this->recognizing($sources, $progress);

        if ($this->hasAmbiguousSource($recognizing)) {
            $output = new SearchOutput(SearchStatus::Pending, sourceChoices: array_keys($recognizing));

            return $this->started($owner, $output, $progress);
        }

        if ($this->hasRecognizingSources($recognizing)) {
            $source = reset($recognizing);
            $this->request($reader, $progress, $source, $deadline, $meter, $fresh);
            $direct = $this->directHit($reader, $progress->sources[$source->qualifiedKey], $source, $fresh);

            if ($direct !== null) {
                $output = $this->measured($progress, $meter, new SearchOutput(SearchStatus::More, directOpen: $direct));

                return $this->started($owner, $output, $progress);
            }
        }

        $run = $this->run($reader, $progress, $sources, $deadline, $meter, $fresh);
        $measured = $this->measured($progress, $meter, $run);

        return $this->started(
            $owner,
            $measured,
            $progress,
        );
    }

    /**
     * @throws SearchHandleRefused
     * @throws SearchStateFull
     */
    private function resume(SearchOwner $owner, SearchReader $reader, string $handle): SearchOutput
    {
        try {
            $position = $this->states->resume($owner, $handle);
        } catch (SearchRestartRequired) {
            return SearchOutput::restart();
        }

        $stored = StoredSearchProgress::from(json_decode($position->state, true, 16, JSON_THROW_ON_ERROR));
        $progress = SearchProgress::fromStored($stored);
        $sources = $this->stillEligible($reader, $progress);

        if ($position->wasResumed()) {
            return $this->replay($reader, $stored, $sources, $position);
        }

        $progress->calls++;
        $meter = new SearchCallMeter();
        $fresh = $this->refreshBuffers($reader, $progress, $sources);
        $ran = $this->run($reader, $progress, $sources, self::deadline(), $meter, $fresh);
        $output = $this->measured($progress, $meter, $ran);
        $page = self::pageOf($output);

        try {
            $next = $this->states->advance($owner, $handle, $page, $progress->toJson());
        } catch (SearchRestartRequired) {
            return SearchOutput::restart();
        }

        if ($this->hasChangedPage($next, $page)) {
            return $this->replay($reader, $stored, $sources, $next);
        }

        return $output->withContinuation($output->status->continues() ? $next->successor : null);
    }

    /**
     * Asks the sources that have no head, at most eight batches a call, until the page is full, every source is
     * done, one stalls for good, the call's time runs out or a source timed out once, then answers with the status
     * that fits.
     *
     * @param  array<string, DeclaredSearchable>  $sources
     * @param  array<string, SearchResult>  $fresh
     */
    private function run(
        SearchReader $reader,
        SearchProgress $progress,
        array $sources,
        int $deadline,
        SearchCallMeter $meter,
        array $fresh,
    ): SearchOutput {
        $emitted = [];
        $timedOut = false;
        $visible = [];
        $batches = 0;
        $batchLimit = max(self::BATCH_LIMIT, self::BATCHES_PER_SOURCE * count($progress->sources));

        while (true) {
            $requested = 0;

            foreach ($progress->sources as $key => $source) {
                if (! $this->canRefillSource($source, $batches, $batchLimit, $deadline)) {
                    continue;
                }

                $batches++;
                $requested++;

                if ($this->request($reader, $progress, $sources[$key], $deadline, $meter, $fresh)) {
                    $source->stalls = 0;

                    continue;
                }

                $source->stalls++;

                if ($source->stalls >= self::STALL_LIMIT) {
                    return $this->incomplete($progress, $sources, $emitted, $key)
                        ->withFailedSources($progress->failedSourceKeys());
                }

                $timedOut = true;
            }

            $this->markVisible($progress->sources, $visible);
            $bytesFull = $this->emit($reader, $progress, $sources, $fresh, $visible, $emitted);

            $cannotFitFirstHit = $bytesFull && $emitted === [];

            if ($cannotFitFirstHit) {
                return SearchOutput::resultTooLarge();
            }

            $pageFull = $bytesFull || count($emitted) >= $progress->limit;

            $canRequestAgain = $progress->hasSourceToRefill() && $batches < $batchLimit;

            $shouldEndPage = $pageFull || ! $canRequestAgain || $timedOut || ! self::hasTime($deadline);

            if ($shouldEndPage) {
                break;
            }
        }

        return $this->ended($progress, $sources, $emitted, $timedOut)->withFailedSources($progress->failedSourceKeys());
    }

    /**
     * Writes this call's diagnostic lines, one per source asked, and passes the answer on.
     */
    private function measured(SearchProgress $progress, SearchCallMeter $meter, SearchOutput $output): SearchOutput
    {
        $this->diagnostics->record($progress->calls, $meter);

        return $output;
    }

    /**
     * Asks one source for its next batch and keeps its certified hits; false when it ran past its deadline, spent
     * its work allowance or reported the same work position again, so its answer is discarded. A batch the search
     * cannot use, too large or malformed, marks the source failed and the rest go on.
     *
     * @param  array<string, SearchResult>  $fresh
     */
    private function request(
        SearchReader $reader,
        SearchProgress $progress,
        DeclaredSearchable $declared,
        int $deadline,
        SearchCallMeter $meter,
        array &$fresh,
    ): bool {
        $source = $progress->sources[$declared->qualifiedKey];
        $milliseconds = min(self::SOURCE_MILLISECONDS, self::remainingMilliseconds($deadline));

        $scope = self::scopeOf($progress);
        $pageAllowance = min(SearchQuery::HIT_LIMIT, $progress->limit + 1);
        $budget = WorkAllowance::forBatch($milliseconds);

        $query = new SearchQuery(
            $reader,
            $progress->words,
            $scope,
            $declared->qualifiedKey,
            $pageAllowance,
            $budget,
            $source->position,
        );

        $started = hrtime(true);

        try {
            $batch = $declared->provider($this->container)->search($query);
        } catch (WorkBudgetSpent) {
            return self::isNoted($meter, $declared, $started, $query, 'budget_spent', false);
        } catch (StatementTimedOut) {
            return self::isNoted($meter, $declared, $started, $query, 'statement_cancelled', false);
        } catch (SearchBatchInvalid|SearchValueInvalid) {
            $source->fail();

            return self::isNoted($meter, $declared, $started, $query, 'invalid_batch', true);
        }

        if ($this->hasExceededSourceTime($started)) {
            return self::isNoted($meter, $declared, $started, $query, 'timed_out', false);
        }

        if ($batch->byteSize() > WorkAllowance::BYTE_LIMIT) {
            $source->fail();

            return self::isNoted($meter, $declared, $started, $query, 'too_large', true);
        }

        $kept = $this->keep($source, $declared, $batch, $fresh);
        self::isNoted($meter, $declared, $started, $query, $kept ? $batch->outcome->name() : 'stalled', $kept);

        return $kept;
    }

    /**
     * Adds the batch's work to the source's line for this call and passes on whether its answer was kept.
     */
    private static function isNoted(
        SearchCallMeter $meter,
        DeclaredSearchable $declared,
        int $started,
        SearchQuery $query,
        string $outcome,
        bool $isKept,
    ): bool {
        $meter->add($declared->qualifiedKey, intdiv(hrtime(true) - $started, 1000), $query->budget, $outcome);

        return $isKept;
    }

    /**
     * @param  array<string, SearchResult>  $fresh
     */
    private function keep(SourceProgress $source, DeclaredSearchable $declared, SearchBatch $batch, array &$fresh): bool
    {
        if (! $source->take($batch->outcome)) {
            return false;
        }

        if (! $batch->outcome->canCarryHits()) {
            return true;
        }

        foreach ($batch->hits as $hit) {
            $identity = $hit->identity($declared->qualifiedKey);
            $source->buffer[] = new BufferedHit($identity, $hit->score);
            $fresh[$identity->key()] = $hit;
        }

        return true;
    }

    /**
     * Shows heads in the one global order while every unfinished source has a head to compare, and while the answer
     * has room: a hit that does not fit, even without its optional excerpt, stays held for the next call. True when
     * the answer's bytes are full.
     *
     * @param  array<string, DeclaredSearchable>  $sources
     * @param  array<string, SearchResult>  $fresh
     * @param  array<string, true>  $visible
     * @param  list<EmittedHit>  $emitted
     */
    private function emit(
        SearchReader $reader,
        SearchProgress $progress,
        array $sources,
        array $fresh,
        array $visible,
        array &$emitted,
    ): bool {
        while (count($emitted) < $progress->limit) {
            if ($progress->hasSourceToRefill()) {
                return false;
            }

            $firstSource = $progress->firstSource();
            $head = $firstSource?->head();

            if ($firstSource === null) {
                return false;
            }

            if ($head === null) {
                return false;
            }

            $firstSource->dropHead();

            if ($this->shouldSkipHead($progress, $head, $visible)) {
                continue;
            }

            $hit = $this->shown($reader, $sources[$firstSource->sourceKey], $fresh[$head->identity->key()] ?? null);

            if ($hit === null) {
                continue;
            }

            $fitting = self::fitting($hit, $emitted);

            if ($fitting === null) {
                $firstSource->putBack($head);

                return true;
            }

            $emitted[] = $fitting;
            $progress->deliver($head);
        }

        return false;
    }

    /**
     * The hit as it fits the answer's remaining bytes: whole, or without its optional excerpt; null when neither fits.
     *
     * @param  list<EmittedHit>  $emitted
     */
    private static function fitting(EmittedHit $hit, array $emitted): EmittedHit|null
    {
        $used = array_sum(array_map(fn (EmittedHit $shown) => $shown->byteSize(), $emitted));

        if ($used + $hit->byteSize() <= self::RESPONSE_BYTE_LIMIT) {
            return $hit;
        }

        $bare = $hit->withoutExcerpt();

        if ($used + $bare->byteSize() <= self::RESPONSE_BYTE_LIMIT) {
            return $bare;
        }

        return null;
    }

    /**
     * The hit as shown, when its current match is known and the reader may still open it now.
     */
    private function shown(SearchReader $reader, DeclaredSearchable $source, SearchResult|null $result = null): EmittedHit|null
    {
        if ($this->hasNoEligibleResult($result, $reader, $source)) {
            return null;
        }

        $access = $this->eligibility->access($source);

        if (! $access->admitsOpen($reader, $result->reference->id)) {
            return null;
        }

        return EmittedHit::of($source, $result, $access->openAction($result->reference->id, $result->location));
    }

    /**
     * The direct open of the recognized reference: the source's first hit when it is a reference hit the reader may
     * open; an absent or refused target gives none, so the search answers as an ordinary one.
     *
     * @param  array<string, SearchResult>  $fresh
     */
    private function directHit(
        SearchReader $reader,
        SourceProgress $source,
        DeclaredSearchable $declared,
        array $fresh,
    ): EmittedHit|null {
        $head = $source->head();

        if (! $this->isReferenceHead($head)) {
            return null;
        }

        $visible = [];
        $this->markVisible([$source], $visible);

        if (! $this->hasVisibleRecord($head, $visible)) {
            return null;
        }

        return $this->shown($reader, $declared, $fresh[$head->identity->key()] ?? null);
    }

    /**
     * Rereads every held hit of each source in one refresh and keeps those still matching at the same tier.
     *
     * @param  array<string, DeclaredSearchable>  $sources
     * @return array<string, SearchResult>
     */
    private function refreshBuffers(SearchReader $reader, SearchProgress $progress, array $sources): array
    {
        $fresh = [];

        foreach ($progress->sources as $key => $source) {
            $hasBuffer = $source->buffer !== [];

            if (! $hasBuffer) {
                continue;
            }

            $current = $this->refreshed($reader, $progress, $sources[$key], $source->buffer);

            $fresh = [
                ...$fresh,
                ...$source->keepStillMatching($current),
            ];
        }

        return $fresh;
    }

    /**
     * @param  list<BufferedHit>  $held
     */
    private function refreshed(
        SearchReader $reader,
        SearchProgress $progress,
        DeclaredSearchable $declared,
        array $held,
    ): SearchBatch {
        $scope = self::scopeOf($progress);

        $query = new SearchQuery(
            $reader,
            $progress->words,
            $scope,
            $declared->qualifiedKey,
            1,
            WorkAllowance::forBatch(self::SOURCE_MILLISECONDS),
        );

        return $declared->provider($this->container)->search(
            $query->refreshing(array_map(fn (BufferedHit $hit) => $hit->identity, $held)),
        );
    }

    /**
     * The page a retained position produced before, reread and rechecked, so a replay never shows saved text.
     *
     * @param  array<string, DeclaredSearchable>  $sources
     *
     * @throws SearchRestartRequired
     */
    private function replay(
        SearchReader $reader,
        StoredSearchProgress $stored,
        array $sources,
        SearchPosition $position,
    ): SearchOutput {
        $progress = SearchProgress::fromStored($stored);
        $page = StoredSearchPage::from(json_decode($position->replayedPage(), true, 8, JSON_THROW_ON_ERROR));
        $status = $page->status;
        $pageHits = array_map(fn (StoredSearchHit $stored) => $stored->toBufferedHit(), $page->hits);
        $held = [];

        foreach ($pageHits as $hit) {
            $hasSource = isset($sources[$hit->identity->sourceKey]);

            if ($hasSource) {
                $held[$hit->identity->sourceKey][] = $hit;
            }
        }

        $current = [];
        $visible = $this->visibleAmong(array_merge(...array_values($held)));

        foreach ($held as $key => $hits) {
            $batch = $this->refreshed($reader, $progress, $sources[$key], $hits);

            foreach ($hits as $hit) {
                $match = $batch->currentMatch($hit->identity);
                $isSeen = isset($visible[self::recordKey($hit->identity->recordType, $hit->identity->recordId)]);
                $current[$hit->identity->key()] = $this->shownMatch($isSeen, $reader, $sources, $key, $match);
            }
        }

        $hits = [];

        foreach ($pageHits as $hit) {
            $shown = $current[$hit->identity->key()] ?? null;

            if ($shown !== null) {
                $hits[] = $shown;
            }
        }

        return new SearchOutput(
            $status,
            $hits,
            narrowerScopes: $page->narrower,
            continuation: $status->continues() ? $position->successor : null,
        );
    }

    /**
     * @param  array<string, DeclaredSearchable>  $sources
     * @param  list<EmittedHit>  $emitted
     */
    private function ended(SearchProgress $progress, array $sources, array $emitted, bool $isTimedOut): SearchOutput
    {
        if ($progress->isFinished()) {
            return new SearchOutput(SearchStatus::Complete, $emitted);
        }

        if ($this->hasEmittedRecords($emitted)) {
            $progress->idleCalls = 0;

            return new SearchOutput($isTimedOut ? SearchStatus::Retryable : SearchStatus::More, $emitted);
        }

        $progress->idleCalls++;

        if ($progress->idleCalls >= self::IDLE_CALL_LIMIT) {
            return $this->incomplete($progress, $sources, $emitted);
        }

        return new SearchOutput($isTimedOut ? SearchStatus::Retryable : SearchStatus::Pending);
    }

    /**
     * Ends this attempt with no cursor, offering each other source as a fresh scope only when narrowing avoids the
     * source that stalled.
     *
     * @param  array<string, DeclaredSearchable>  $sources
     * @param  list<EmittedHit>  $emitted
     */
    private function incomplete(
        SearchProgress $progress,
        array $sources,
        array $emitted,
        string|null $stalledKey = null,
    ): SearchOutput {
        $keys = array_keys($sources);

        $unfinished = array_filter(
            $keys,
            fn (string $key) => $key !== $stalledKey && ! $progress->sources[$key]->isDone(),
        );

        $others = array_values($unfinished);

        $narrower = count($sources) > 1 && $progress->within === null ? $others : [];

        return new SearchOutput(
            SearchStatus::Incomplete,
            $emitted,
            narrowerScopes: $narrower,
            words: $narrower === [] ? null : $progress->words->text,
            reason: $narrower === [] ? self::LIMIT_REACHED : self::SOURCE_STALLED,
        );
    }

    /**
     * Keeps the progress of a fresh search behind a new handle when the answer continues.
     *
     * @throws SearchStateFull
     */
    private function started(SearchOwner $owner, SearchOutput $output, SearchProgress $progress): SearchOutput
    {
        if (! $output->status->continues()) {
            return $output;
        }

        return $output->withContinuation($this->states->start($owner, $progress->toJson()));
    }

    /**
     * The eligible sources the scope covers, by qualified key in binary order; the set is fixed for the search.
     *
     * @return array<string, DeclaredSearchable>
     */
    private function sourcesFor(SearchReader $reader, SearchScope $scope): array
    {
        $sources = [];

        foreach ($this->eligibility->eligible($reader) as $source) {
            if ($scope->covers($source->qualifiedKey)) {
                $sources[$source->qualifiedKey] = $source;
            }
        }

        return $sources;
    }

    /**
     * The sources of a resumed search the reader may still search; the work of one it lost is discarded.
     *
     * @return array<string, DeclaredSearchable>
     */
    private function stillEligible(SearchReader $reader, SearchProgress $progress): array
    {
        $eligible = $this->sourcesFor($reader, self::scopeOf($progress));

        foreach (array_keys($progress->sources) as $key) {
            $isEligible = isset($eligible[$key]);

            if (! $isEligible) {
                unset($progress->sources[$key]);
            }
        }

        return array_intersect_key($eligible, $progress->sources);
    }

    /**
     * The sources whose recognizer reads the whole words as one of its complete references.
     *
     * @param  array<string, DeclaredSearchable>  $sources
     * @return array<string, DeclaredSearchable>
     */
    private function recognizing(array $sources, SearchProgress $progress): array
    {
        return array_filter(
            $sources,
            fn (DeclaredSearchable $source) => $this->recognizes($source, $progress->words->text),
        );
    }

    /**
     * Whether the source's recognizer reads the text as one of its complete references.
     */
    private function recognizes(DeclaredSearchable $source, string $text): bool
    {
        $recognizer = $source->recognizer($this->container);

        return $recognizer?->recognize($text) !== null;
    }

    /**
     * Checks every held record not checked yet in one batch: the records the reader may see, by type and id, through
     * the owners' record providers. A record of a type no provider answers for is never visible.
     *
     * @param  array<string, SourceProgress>|list<SourceProgress>  $sources
     * @param  array<string, true>  $visible
     */
    private function markVisible(array $sources, array &$visible): void
    {
        $held = [];

        foreach ($sources as $source) {
            foreach ($source->buffer as $hit) {
                if (! $this->hasVisibleRecord($hit, $visible)) {
                    $held[] = $hit;
                }
            }
        }

        $visible = [
            ...$visible,
            ...$this->visibleAmong($held),
        ];
    }

    /**
     * @param  list<BufferedHit>  $held
     * @return array<string, true>
     */
    private function visibleAmong(array $held): array
    {
        $known = $this->records->types();
        $records = [];

        foreach ($held as $hit) {
            if (! $this->isKnownRecordType($hit, $known)) {
                continue;
            }

            $key = self::recordKey($hit->identity->recordType, $hit->identity->recordId);
            $records[$key] = new RecordIdentity($hit->identity->recordType, $hit->identity->recordId);
        }

        if (! $this->hasRecords($records)) {
            return [];
        }

        $visible = [];

        foreach ($this->records->visibleCards(array_values($records)) as $card) {
            $visible[self::recordKey($card->type, $card->id)] = true;
        }

        return $visible;
    }

    private static function recordKey(string $type, string $id): string
    {
        return "{$type}\0{$id}";
    }

    private static function pageOf(SearchOutput $output): string
    {
        return StoredSearchPage::from($output)->toJson();
    }

    private function hasChangedPage(SearchPosition $next, string $page): bool
    {
        return $next->page !== $page;
    }

    private function canRefillSource(SourceProgress $source, int $batches, int $batchLimit, int $deadline): bool
    {
        return $source->awaitsRefill() && $batches < $batchLimit && self::hasTime($deadline);
    }

    /** @param array<string, true> $visible */
    private function shouldSkipHead(SearchProgress $progress, BufferedHit $head, array $visible): bool
    {
        return $progress->wasDelivered($head->identity) || ! $progress->isAfterLastShown($head)
            || ! $this->hasVisibleRecord($head, $visible);
    }

    /** @phpstan-assert-if-true !=null $head */
    private function isReferenceHead(BufferedHit|null $head = null): bool
    {
        return $head !== null && $head->score === ScoreTier::Reference;
    }

    /** @param array<string, true> $visible */
    private function hasVisibleRecord(BufferedHit $hit, array $visible): bool
    {
        return isset($visible[self::recordKey($hit->identity->recordType, $hit->identity->recordId)]);
    }

    /** @param list<string> $known */
    private function isKnownRecordType(BufferedHit $hit, array $known): bool
    {
        return in_array($hit->identity->recordType, $known, true);
    }

    private static function scopeOf(SearchProgress $progress): SearchScope
    {
        if ($progress->within === null) {
            return SearchScope::everywhere();
        }

        return SearchScope::within($progress->within);
    }

    private static function deadline(): int
    {
        return hrtime(true) + self::CALL_MILLISECONDS * 1_000_000;
    }

    private static function hasTime(int $deadline): bool
    {
        return hrtime(true) < $deadline;
    }

    private static function remainingMilliseconds(int $deadline): int
    {
        return max(1, intdiv($deadline - hrtime(true), 1_000_000));
    }

    /**
     * @param  array<string, DeclaredSearchable>  $sources
     */
    private function shownMatch(
        bool $isSeen,
        SearchReader $reader,
        array $sources,
        string $key,
        SearchResult|null $match = null,
    ): EmittedHit|null {
        if (! $isSeen) {
            return null;
        }

        return $this->shown($reader, $sources[$key], $match);
    }

    /**
     * @param  array<array-key, mixed>  $recognizing
     *
     * @phpstan-assert-if-true !array{} $recognizing
     */
    private function hasRecognizingSources(array $recognizing): bool
    {
        return $recognizing !== [];
    }

    /**
     * @param  array<array-key, mixed>  $emitted
     *
     * @phpstan-assert-if-true !array{} $emitted
     */
    private function hasEmittedRecords(array $emitted): bool
    {
        return $emitted !== [];
    }

    /**
     * @param  array<array-key, mixed>  $records
     *
     * @phpstan-assert-if-true !array{} $records
     */
    private function hasRecords(array $records): bool
    {
        return ! ($records === []);
    }

    /** @param  array<array-key, mixed>  $recognizing */
    private function hasAmbiguousSource(array $recognizing): bool
    {
        return count($recognizing) > 1;
    }

    /**
     * @param  array<array-key, mixed>  $sources
     * @phpstan-assert-if-false !=array{} $sources
     */
    private function hasNoSearchableRequest(array $sources, \App\Search\Dtos\SearchRequest $request): bool
    {
        return $sources === [] || $request->words === null;
    }

    private function hasExceededSourceTime(array|int|float|false $started): bool
    {
        return hrtime(true) - $started > self::SOURCE_MILLISECONDS * 1_000_000;
    }

    /** @phpstan-assert-if-false !=null $result */
    private function hasNoEligibleResult(
        \App\Search\Dtos\SearchResult|null $result,
        \App\Search\Dtos\SearchReader $reader,
        \App\Search\Dtos\DeclaredSearchable $source,
    ): bool
    {
        return $result === null || ! $this->eligibility->admits($reader, $source);
    }
}
