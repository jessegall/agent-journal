<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Agents\Dtos\EvidenceRange;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Concerns\FindsForUpdate;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Processes\Data\SegmentProjection;
use App\Deprecated\Processes\Dtos\CapturedSegment;
use App\Deprecated\Processes\Dtos\OutputWindow;
use App\Deprecated\Processes\Dtos\RunStatus;
use App\Deprecated\Processes\Dtos\SegmentEnd;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Enums\PositionPurpose;
use App\Deprecated\Processes\Enums\SegmentEndType;
use App\Deprecated\Processes\Events\SegmentRunCaptured;
use App\Deprecated\Processes\Events\SegmentRunCaptureMarked;
use App\Deprecated\Processes\Events\SegmentRunDrained;
use App\Deprecated\Processes\Events\SegmentRunLost;
use App\Deprecated\Processes\Events\SegmentRunProcessFinished;
use App\Deprecated\Processes\Events\SegmentRunSkipped;
use App\Deprecated\Processes\Events\SegmentRunSpawnFailed;
use App\Deprecated\Processes\Events\SegmentRunStarted;
use App\Deprecated\Processes\Events\SegmentRunStopped;
use App\Deprecated\Processes\Exceptions\SegmentTransitionRefused;
use App\Deprecated\Processes\Models\Concerns\Api\SegmentRunRelationApi;
use App\Deprecated\Processes\Resources\SegmentRunResource;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Enums\EvidenceSource;
use App\Deprecated\Shell\Models\EvidenceRead;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\OutputChunk;
use App\Deprecated\Processes\Models\ReaderPosition;
use App\Deprecated\Processes\Models\OutputAssessment;
use App\Deprecated\Processes\Models\ReaderRevision;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Models\ResultReceipt;

/**
 * @property string $id
 * @property string $process_run_id
 * @property int $syntax_node
 * @property string $segment_id
 * @property int $attempt
 * @property string|null $parent_segment_run_id
 * @property string $operation
 * @property LifecycleStatus $lifecycle
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $ended_at
 * @property int|null $pid
 * @property string|null $host
 * @property SegmentEndType $end_type
 * @property int $end_code
 * @property string|null $end_reason
 * @property bool $streams_drained
 * @property string $skip_reason
 * @property string $stop_reason
 * @property CaptureStatus $capture_state
 * @property array<string,int> $stream_offsets
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, OutputAssessment> $assessments
 * @property-read int|null $assessments_count
 * @property-read CapturedSegment $captured
 * @property-read Collection<int, OutputChunk> $chunks
 * @property-read int|null $chunks_count
 * @property-read SegmentEnd $end
 * @property-read Collection<int, EvidenceRead> $evidenceReads
 * @property-read int|null $evidence_reads_count
 * @property-read OutputAssessment|null $latestAssessment
 * @property-read Option<ReaderPosition> $live_position
 * @property-read Option<OutputChunk> $newest_chunk
 * @property-read Option<ReaderPosition> $newest_position
 * @property-read Collection<int, OutputChunk> $outputChunks
 * @property-read int|null $output_chunks_count
 * @property-read SegmentRun|null $parentSegmentRun
 * @property-read Collection<int, ReaderPosition> $positions
 * @property-read int|null $positions_count
 * @property-read ProcessRun $processRun
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, ResultReceipt> $resultReceipts
 * @property-read int|null $result_receipts_count
 * @property-read ProcessRun $run
 * @property-read RunStatus $run_status
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SegmentRun extends JournalModel
{
    use FindsForUpdate;
    use Linkable;
    use SegmentRunRelationApi;

    /**
     * The most recently written segments one catch-up of the live readers reads on.
     */
    public const int CATCH_UP_LIMIT = 100;

    /**
     * The most ended segments of a run one batch of events sends to be assessed.
     */
    public const int ASSESSMENT_BATCH = 100;

    /**
     * The most segments one cleaning of process output takes.
     */
    public const int CLEANING_BATCH = 5_000;

    /**
     * How far back a catch-up of the live readers looks for written segments.
     */
    public const int CATCH_UP_LOOKBACK_MINUTES = 10;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'lifecycle' => 'queued',
        'end_type' => 'not_yet',
        'capture_state' => 'recording',
        'stream_offsets' => '{}',
        'skip_reason' => '',
        'stop_reason' => '',
    ];

    /**
     * @return array<string, string>
     *
     * @column stream_offsets array<string,int>
     */
    protected function casts(): array
    {
        return [
            'syntax_node' => 'integer',
            'attempt' => 'integer',
            'lifecycle' => LifecycleStatus::class,
            'started_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'pid' => 'integer',
            'end_type' => SegmentEndType::class,
            'end_code' => 'integer',
            'streams_drained' => 'boolean',
            'capture_state' => CaptureStatus::class,
            'stream_offsets' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The run of one segment of a process run, queued and not yet started.
     */
    public static function create(ProcessRun $run, SegmentKey $segment): self
    {
        $segmentRun = new self();
        $segmentRun->process_run_id = $run->id;
        $segmentRun->syntax_node = $segment->node;
        $segmentRun->segment_id = $segment->segmentId();
        $segmentRun->attempt = $segment->attempt;
        $segmentRun->operation = $segment->operation;
        $segmentRun->saveAndAssert();

        return $segmentRun;
    }

    // ----------[ Mutations ]----------

    /**
     * Starts the segment on a host, in its own process, or with no process for a builtin that runs inside the
     * supervisor.
     */
    public function start(string $host, int|null $pid = null): void
    {
        $this->moveTo(LifecycleStatus::Running);
        $this->pid = $pid;
        $this->host = $host;
        $this->started_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new SegmentRunStarted($this->id, $host));
    }

    /**
     * Records the process end; the segment drains its streams before it ends.
     */
    public function finishProcess(SegmentEnd $end): void
    {
        $this->moveTo(LifecycleStatus::Draining);
        $this->end_type = $end->type;
        $this->end_code = $end->code;
        $this->end_reason = $end->reason;
        $this->saveAndAssert();
        $this->raise(new SegmentRunProcessFinished($this->id));
    }

    /**
     * Records that every stream was read to its end, and ends the segment.
     */
    public function finishDraining(): void
    {
        $this->assertDrained();
        $this->moveTo(LifecycleStatus::Ended);
        $this->streams_drained = true;
        $this->ended_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new SegmentRunDrained($this->id));
    }

    /**
     * Records how far a stream was captured, as the byte offset after its last chunk.
     */
    public function captureUpTo(OutputChunk $chunk): void
    {
        $this->stream_offsets = [
            ...$this->stream_offsets,
            $chunk->stream->value => $chunk->offset + $chunk->length,
        ];

        $this->saveAndAssert();

        $this->raise(
            new SegmentRunCaptured($this->process_run_id, $this->id, $chunk->stream->value, $chunk->offset, $chunk->length),
        );
    }

    /**
     * The segment's output capture is in the state given.
     */
    public function markCapture(CaptureStatus $status): void
    {
        $this->capture_state = $status;
        $this->saveAndAssert();
        $this->raise(new SegmentRunCaptureMarked($this->id, $status));
    }

    /**
     * Stops the segment on a stop request; its partial output stays as diagnostics.
     */
    public function stop(string $reason): void
    {
        $this->stop_reason = $reason;
        $this->capture_state = CaptureStatus::Incomplete;
        $this->finishAs(LifecycleStatus::Stopped);
        $this->raise(new SegmentRunStopped($this->id, $reason));
    }

    /**
     * The supervisor went silent past its replay window: the segment ends without a status, its capture incomplete and
     * its bytes kept. Silence is never a success.
     */
    public function lose(): void
    {
        $this->end_type = SegmentEndType::Unavailable;
        $this->end_code = 0;
        $this->end_reason = 'exit_unavailable: the supervisor stopped reporting';
        $this->capture_state = CaptureStatus::Incomplete;
        $this->finishAs(LifecycleStatus::Lost);
        $this->raise(new SegmentRunLost($this->id));
    }

    /**
     * The segment could not be started, for the reason given.
     */
    public function failToSpawn(string $reason): void
    {
        $this->end_type = SegmentEndType::Unavailable;
        $this->end_reason = $reason;
        $this->finishAs(LifecycleStatus::SpawnFailed);
        $this->raise(new SegmentRunSpawnFailed($this->id, $reason));
    }

    /**
     * Skips a segment its controlling result decided against, such as the right side of a failed &&.
     */
    public function skip(string $controllingResult): void
    {
        $this->skip_reason = $controllingResult;
        $this->finishAs(LifecycleStatus::Skipped);
        $this->raise(new SegmentRunSkipped($this->id));
    }

    /**
     * The digest of each stream's chunk manifest: its chunk checksums in offset order.
     *
     * @return array<string, string>
     */
    public function manifestDigests(): array
    {
        $checksums = [];

        foreach ($this->chunks()->inStreamOrder()->limit(100_000)->get() as $chunk) {
            $checksums[$chunk->stream->value][] = $chunk->checksum;
        }

        return array_map(fn (array $sums) => hash('sha256', implode("\n", $sums)), $checksums);
    }

    /**
     * The streams this segment wrote at least one byte to.
     *
     * @return list<OutputStream>
     */
    public function recordedStreams(): array
    {
        $writtenOffsets = array_filter($this->stream_offsets, fn (int $end) => $end > 0);
        $written = array_keys($writtenOffsets);

        return array_map(fn (string $stream) => OutputStream::from($stream), $written);
    }

    /**
     * How many bytes of the stream are committed: none for a stream the segment never wrote to.
     */
    public function committedLengthOf(OutputStream $stream): int
    {
        if ($this->hasStreamOffset($stream)) {
            return $this->stream_offsets[$stream->value];
        }

        return 0;
    }

    /**
     * One range of every byte for each stream the segment wrote.
     *
     * @return list<EvidenceRange>
     */
    public function shownRanges(): array
    {
        return array_map(fn (OutputStream $stream) => $this->shownRangeOf($stream), $this->recordedStreams());
    }

    /**
     * The window of a stream from the first byte, at most this many bytes, with only the chunks that meet it.
     */
    public function outputWindow(OutputStream $stream, int $firstByte, int $length): OutputWindow
    {
        $endByte = $firstByte + $length;
        $chunks = $this->chunks()->withStream($stream)->meetingRange($firstByte, $endByte)->lazyById(200, 'offset');
        $resources = $chunks->map(static fn (OutputChunk $chunk) => $chunk->asResource());

        return new OutputWindow($stream, $firstByte, $endByte, $resources);
    }

    /**
     * The window a tail of a stream reads: its last committed bytes, at most a tail's worth.
     */
    public function outputTailWindow(OutputStream $stream): OutputWindow
    {
        $endByte = $this->committedLengthOf($stream);
        $start = OutputWindow::tailStartBefore($endByte);

        return $this->outputWindow($stream, $start, $endByte - $start);
    }

    /**
     * Every recorded stream of the segment, whole, as the windows a replay reads.
     *
     * @return list<OutputWindow>
     */
    public function recordedOutputs(): array
    {
        return array_map(fn (OutputStream $stream) => $this->outputFrom($stream, 0), $this->recordedStreams());
    }

    /**
     * The committed chunks of a stream from an offset on, up to what the stream has committed.
     */
    public function outputFrom(OutputStream $stream, int $offset): OutputWindow
    {
        $chunks = $this->chunks()->withStream($stream)->fromOffset($offset)->lazyById(200);
        $resources = $chunks->map(static fn (OutputChunk $chunk) => $chunk->asResource());
        $endByte = $this->committedLengthOf($stream);

        return new OutputWindow($stream, $offset, $endByte, $resources);
    }

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SegmentRunResource
    {
        return SegmentRunResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The segment as the evidence checks read it: its run, itself and its stored chunks, when they are loaded.
     *
     * @return Attribute<CapturedSegment, never>
     */
    protected function captured(): Attribute
    {
        return Accessor::get(function () {
            $run = $this->run->asResource();
            $segment = $this->asResource();

            return new CapturedSegment($run, $segment, $segment->chunks);
        });
    }

    /**
     * @return Attribute<SegmentEnd, never>
     */
    protected function end(): Attribute
    {
        return Accessor::get($this->endOfRecord(...));
    }

    /** @return Attribute<RunStatus, never> */
    protected function runStatus(): Attribute
    {
        return Accessor::get(fn () => new RunStatus(
            $this->lifecycle,
            $this->capture_state,
            $this->started_at,
            $this->ended_at,
        ));
    }

    /**
     * The position a reader moved last, none before any reader read the segment.
     *
     * @return Attribute<Option<ReaderPosition>, never>
     */
    protected function newestPosition(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->positions()->newestUpdatedFirst()->first()));
    }

    /**
     * The live reader's position, none while no live reader reads the segment.
     *
     * @return Attribute<Option<ReaderPosition>, never>
     */
    protected function livePosition(): Attribute
    {
        return Accessor::get(
            fn () => Option::fromValue($this->positions()->withPurpose(PositionPurpose::Live)->first()),
        );
    }

    /**
     * The chunk at the furthest offset, none before any output was captured.
     *
     * @return Attribute<Option<OutputChunk>, never>
     */
    protected function newestChunk(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->chunks()->byOffsetDescending()->first()));
    }

    // ----------[ Relations ]----------

    /**
     * The run the segment belongs to, whoever acts and whichever project is selected: whoever holds the segment
     * reaches its run.
     *
     * @return BelongsTo<ProcessRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ProcessRun::class, 'process_run_id')->withoutGlobalScopes();
    }

    /**
     * What a live page is told of this segment: its newest reader position and its current assessment.
     */
    public function projection(): SegmentProjection
    {
        $position = $this->newest_position;
        $result = $this->currentAssessment();
        $revisionId = $position->map(static fn (ReaderPosition $read) => $read->reader_revision_id);
        $readerRevisionId = $revisionId->getOrElse('');
        $resultId = $result->map(static fn (OutputAssessment $latest) => $latest->id)->getOrElse('');
        $offsets = $position->map(static fn (ReaderPosition $newest) => $newest->checkpoint->offsets)->getOrElse([]);

        return new SegmentProjection($this->id, $readerRevisionId, $resultId, $offsets);
    }

    /**
     * @return Option<OutputAssessment>
     */
    public function currentAssessment(): Option
    {
        $this->loadMissing('latestAssessment');

        return Option::fromValue($this->latestAssessment);
    }

    /**
     * @return HasOne<OutputAssessment, $this>
     */
    public function latestAssessment(): HasOne
    {
        return $this->hasOne(OutputAssessment::class)->latestOfMany('created_at');
    }

    /**
     * @return HasMany<ReaderPosition, $this>
     */
    public function positions(): HasMany
    {
        return $this->hasMany(ReaderPosition::class);
    }

    /**
     * The reader's position on the segment for this purpose.
     *
     * @return HasMany<ReaderPosition, $this>
     */
    public function positionFor(ReaderRevision $revision, PositionPurpose $purpose): HasMany
    {
        return $this->positions()->forPurpose($this, $revision, $purpose);
    }

    /**
     * @return HasMany<OutputAssessment, $this>
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(OutputAssessment::class);
    }

    /**
     * @return HasMany<OutputChunk, $this>
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(OutputChunk::class)->orderBy('id');
    }

    /**
     * @return HasMany<OutputChunk, $this>
     */
    public function outputChunks(): HasMany
    {
        return $this->hasMany(OutputChunk::class, 'segment_run_id');
    }

    /**
     * @return BelongsTo<ProcessRun, $this>
     */
    public function processRun(): BelongsTo
    {
        return $this->belongsTo(ProcessRun::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to finish draining a segment whose streams have not ended.
     *
     * @throws SegmentTransitionRefused
     */
    private function assertDrained(): void
    {
        if (! $this->end->hasEnded()) {
            throw SegmentTransitionRefused::notDrained();
        }
    }

    /**
     * Refuses a move its present lifecycle does not allow.
     *
     * @throws SegmentTransitionRefused
     */
    private function assertCanMoveTo(LifecycleStatus $next): void
    {
        if (! $this->lifecycle->canMoveTo($next)) {
            throw SegmentTransitionRefused::between($this->lifecycle, $next);
        }
    }

    /**
     * @throws SegmentTransitionRefused when a segment ended unavailable keeps no reason
     */
    private function assertEndReasonKept(): void
    {
        if ($this->hasNoReasonForMissingEnd()) {
            throw SegmentTransitionRefused::unavailableWithoutReason();
        }
    }

    // ----------[ Internals ]----------

    /**
     * @throws SegmentTransitionRefused when an unavailable end was stored without its reason
     */
    private function endOfRecord(): SegmentEnd
    {
        $this->assertEndReasonKept();

        return SegmentEnd::described($this->end_type, $this->end_code, $this->end_reason);
    }

    private function shownRangeOf(OutputStream $stream): EvidenceRange
    {
        return EvidenceRange::bytes($this->id, EvidenceSource::of($stream), 0, $this->stream_offsets[$stream->value]);
    }

    private function finishAs(LifecycleStatus $status): void
    {
        $this->moveTo($status);
        $this->ended_at = CarbonImmutable::now();
        $this->save();
    }

    private function moveTo(LifecycleStatus $next): void
    {
        $this->assertCanMoveTo($next);

        $this->lifecycle = $next;
    }

    // ----------[ Scopes ]----------

    /**
     * A batch of the ended segments that no reader assessed yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingAssessment(Builder $query): void
    {
        $query->where('lifecycle', LifecycleStatus::Ended->value)
            ->whereDoesntHave('assessments')
            ->limit(self::ASSESSMENT_BATCH);
    }

    /**
     * The segments of the runs.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, int|string>  $ids  the runs' keys
     */
    #[Scope]
    protected function ofRuns(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereIn('process_run_id', $flatIds);
    }

    /**
     * A batch of the segments of the runs among these ids that a cleaning takes.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function cleaningBatch(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereHas(
            'run',
            static fn (Builder $runs) => $runs->cleaningBatch($flatIds),
        )->limit(self::CLEANING_BATCH);
    }

    /**
     * The segments that ran the operation.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofOperation(Builder $query, string $operation): void
    {
        $query->where('operation', $operation);
    }

    /**
     * The segments that ran the syntax node.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function atNode(Builder $query, int $node): void
    {
        $query->where('syntax_node', $node);
    }

    /**
     * The segments newest attempt first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestAttemptFirst(Builder $query): void
    {
        $query->orderByDesc('attempt');
    }

    /**
     * The newest attempt of the run's segment at this node.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function latestAttemptAt(Builder $query, string $runId, int $node): void
    {
        $query->ofProcessRun($runId)->atNode($node)->newestAttemptFirst();
    }

    /**
     * The rows of the given attempt.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withAttempt(Builder $query, int $attempt): void
    {
        $query->where('attempt', $attempt);
    }

    /**
     * The segment that was queued last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function startedLastFirst(Builder $query): void
    {
        $query->latest('created_at')->latest('id');
    }

    /**
     * The rows of the given process run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProcessRun(Builder $query, string $runId): void
    {
        $query->where('process_run_id', $runId);
    }

    /**
     * The run's segments, as many as a run keeps.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRunBatch(Builder $query, string $runId): void
    {
        $query->ofProcessRun($runId)->limit(ProcessRun::SEGMENT_LIMIT);
    }

    /**
     * The run's segment at this key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function atSegment(Builder $query, string $runId, SegmentKey $segment): void
    {
        $query->ofProcessRun($runId)->atNode($segment->node)->withAttempt($segment->attempt);
    }

    /**
     * The segments written within the catch-up lookback, the newest first, at most as many as one catch-up reads on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function writtenRecently(Builder $query): void
    {
        $since = CarbonImmutable::now()->subMinutes(self::CATCH_UP_LOOKBACK_MINUTES);
        $query->withOutputSince($since)->limit(self::CATCH_UP_LIMIT);
    }

    /**
     * The segment runs that committed output since a moment, the newest first: the ones a live reader may still be
     * behind on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withOutputSince(Builder $query, CarbonImmutable $since): void
    {
        $query->where('updated_at', '>=', $since)->orderByDesc('updated_at');
    }

    /**
     * The segment runs by their syntax node, then their attempt.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function bySyntaxNodeThenAttempt(Builder $query): void
    {
        $query->orderBy('syntax_node');
        $query->orderBy('attempt');
    }

    /**
     * The segment runs, the latest attempt first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastAttemptFirst(Builder $query): void
    {
        $query->orderByDesc('attempt');
    }

    /**
     * The parent segment run the record belongs to.
     *
     * @return BelongsTo<SegmentRun, $this>
     */
    public function parentSegmentRun(): BelongsTo
    {
        return $this->belongsTo(SegmentRun::class, 'parent_segment_run_id');
    }

    /**
     * The evidence reads of the record.
     *
     * @return HasMany<EvidenceRead, $this>
     */
    public function evidenceReads(): HasMany
    {
        return $this->hasMany(EvidenceRead::class, 'segment_run_id');
    }

    /**
     * The result receipts of the record.
     *
     * @return HasMany<ResultReceipt, $this>
     */
    public function resultReceipts(): HasMany
    {
        return $this->hasMany(ResultReceipt::class, 'segment_run_id');
    }

    private function hasStreamOffset(OutputStream $stream): bool
    {
        return array_key_exists($stream->value, $this->stream_offsets);
    }

    /** @phpstan-assert-if-true =null $this->end_reason */
    private function hasNoReasonForMissingEnd(): bool
    {
        return $this->end_type === SegmentEndType::Unavailable && $this->end_reason === null;
    }
}
