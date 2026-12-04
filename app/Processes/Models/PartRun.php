<?php

declare(strict_types=1);

namespace App\Processes\Models;

use App\Agents\Dtos\EvidenceRange;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Processes\Dtos\PartEnd;
use App\Processes\Dtos\PartKey;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\OutputStream;
use App\Processes\Enums\PartEndType;
use App\Processes\Events\PartRunCaptured;
use App\Processes\Events\PartRunCaptureMarked;
use App\Processes\Events\PartRunDrained;
use App\Processes\Events\PartRunLost;
use App\Processes\Events\PartRunProcessFinished;
use App\Processes\Events\PartRunSkipped;
use App\Processes\Events\PartRunSpawnFailed;
use App\Processes\Events\PartRunStarted;
use App\Processes\Events\PartRunStopped;
use App\Processes\Exceptions\PartTransitionRefused;
use App\Processes\Resources\PartRunResource;
use App\Records\Contracts\ReadableModel;
use App\Shell\Enums\EvidenceSource;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\Concerns\FindsForUpdate;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $process_run_id
 * @property int $syntax_node
 * @property string $part_id
 * @property int $attempt
 * @property string|null $parent_part_run_id
 * @property string $operation
 * @property LifecycleStatus $lifecycle
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $ended_at
 * @property int|null $pid
 * @property string|null $host
 * @property PartEndType $end_type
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
 * @property-read Collection<int, OutputChunk> $chunks
 * @property-read int|null $chunks_count
 * @property-read mixed $end
 * @property-read ProcessRun $run
 *
 * @mixin \Eloquent
 */
final class PartRun extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use FindsForUpdate;
    use Linkable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'lifecycle' => 'queued',
        'end_type' => 'not_yet',
        'capture_state' => 'recording',
        'stream_offsets' => '{}',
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
            'end_type' => PartEndType::class,
            'end_code' => 'integer',
            'streams_drained' => 'boolean',
            'capture_state' => CaptureStatus::class,
            'stream_offsets' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The run of one part of a process run, queued and not yet started.
     */
    public static function create(ProcessRun $run, PartKey $part): self
    {
        $partRun = new self();
        $partRun->process_run_id = $run->id;
        $partRun->syntax_node = $part->node;
        $partRun->part_id = $part->partId();
        $partRun->attempt = $part->attempt;
        $partRun->operation = $part->operation;
        $partRun->saveAndAssert();

        return $partRun;
    }

    // ----------[ Mutations ]----------

    /**
     * Starts the part on a host, in its own process, or with no process for a builtin that runs inside the
     * supervisor.
     */
    public function start(string $host, int|null $pid = null): void
    {
        $this->moveTo(LifecycleStatus::Running);
        $this->pid = $pid;
        $this->host = $host;
        $this->started_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new PartRunStarted($this->id, $host));
    }

    /**
     * Records the process end; the part drains its streams before it ends.
     */
    public function finishProcess(PartEnd $end): void
    {
        $this->moveTo(LifecycleStatus::Draining);
        $this->end_type = $end->type;
        $this->end_code = $end->code;
        $this->end_reason = $end->reason;
        $this->saveAndAssert();
        $this->raise(new PartRunProcessFinished($this->id));
    }

    /**
     * Records that every stream was read to its end, and ends the part.
     */
    public function finishDraining(): void
    {
        $this->assertDrained();
        $this->moveTo(LifecycleStatus::Ended);
        $this->streams_drained = true;
        $this->ended_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new PartRunDrained($this->id));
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
        $this->raise(new PartRunCaptured($this->id));
    }

    /**
     * The part's output capture is in the state given.
     */
    public function markCapture(CaptureStatus $status): void
    {
        $this->capture_state = $status;
        $this->saveAndAssert();
        $this->raise(new PartRunCaptureMarked($this->id, $status));
    }

    /**
     * Stops the part on a stop request; its partial output stays as diagnostics.
     */
    public function stop(string $reason): void
    {
        $this->stop_reason = $reason;
        $this->capture_state = CaptureStatus::Incomplete;
        $this->finishAs(LifecycleStatus::Stopped);
        $this->raise(new PartRunStopped($this->id, $reason));
    }

    /**
     * The supervisor went silent past its replay window: the part ends without a status, its capture incomplete and
     * its bytes kept. Silence is never a success.
     */
    public function lose(): void
    {
        $this->end_type = PartEndType::Unavailable;
        $this->end_code = 0;
        $this->end_reason = 'exit_unavailable: the supervisor stopped reporting';
        $this->capture_state = CaptureStatus::Incomplete;
        $this->finishAs(LifecycleStatus::Lost);
        $this->raise(new PartRunLost($this->id));
    }

    /**
     * The part could not be started, for the reason given.
     */
    public function failToSpawn(string $reason): void
    {
        $this->end_type = PartEndType::Unavailable;
        $this->end_reason = $reason;
        $this->finishAs(LifecycleStatus::SpawnFailed);
        $this->raise(new PartRunSpawnFailed($this->id, $reason));
    }

    /**
     * Skips a part its controlling result decided against, such as the right side of a failed &&.
     */
    public function skip(string $controllingResult): void
    {
        $this->skip_reason = $controllingResult;
        $this->finishAs(LifecycleStatus::Skipped);
        $this->raise(new PartRunSkipped($this->id));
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
     * The streams this part wrote at least one byte to.
     *
     * @return list<OutputStream>
     */
    public function recordedStreams(): array
    {
        $written = array_keys(array_filter($this->stream_offsets, fn (int $end) => $end > 0));

        return array_map(fn (string $stream) => OutputStream::from($stream), $written);
    }

    /**
     * How many bytes of the stream are committed: none for a stream the part never wrote to.
     */
    public function committedLengthOf(OutputStream $stream): int
    {
        if (array_key_exists($stream->value, $this->stream_offsets)) {
            return $this->stream_offsets[$stream->value];
        }

        return 0;
    }

    /**
     * One range of every byte for each stream the part wrote.
     *
     * @return list<EvidenceRange>
     */
    public function shownRanges(): array
    {
        return array_map(fn (OutputStream $stream) => $this->shownRangeOf($stream), $this->recordedStreams());
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): PartRunResource
    {
        return PartRunResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<PartEnd, never>
     */
    protected function end(): Attribute
    {
        return Accessor::get($this->endOfRow(...));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ProcessRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ProcessRun::class, 'process_run_id');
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
        return $this->hasMany(OutputChunk::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to finish draining a part whose streams have not ended.
     *
     * @throws PartTransitionRefused
     */
    private function assertDrained(): void
    {
        if (! $this->end->hasEnded()) {
            throw PartTransitionRefused::notDrained();
        }
    }

    /**
     * Refuses a move its present lifecycle does not allow.
     *
     * @throws PartTransitionRefused
     */
    private function assertCanMoveTo(LifecycleStatus $next): void
    {
        if (! $this->lifecycle->canMoveTo($next)) {
            throw PartTransitionRefused::between($this->lifecycle, $next);
        }
    }

    /**
     * @throws PartTransitionRefused when a part ended unavailable keeps no reason
     */
    private function assertEndReasonKept(): void
    {
        if ($this->end_reason === null) {
            throw PartTransitionRefused::unavailableWithoutReason();
        }
    }

    // ----------[ Internals ]----------

    /**
     * @throws PartTransitionRefused when an unavailable end was stored without its reason
     */
    private function endOfRow(): PartEnd
    {
        if ($this->end_type !== PartEndType::Unavailable) {
            return match ($this->end_type) {
                PartEndType::NotYet => PartEnd::notYet(),
                PartEndType::Exited => PartEnd::exited($this->end_code),
                PartEndType::Signalled => PartEnd::signalled($this->end_code),
            };
        }

        $this->assertEndReasonKept();

        return PartEnd::unavailable((string) $this->end_reason);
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

    // ----------[ Queries ]----------

    /**
     * Whether the run ran any part at all.
     */
    public static function hasAnyOf(string $runId): bool
    {
        return self::query()->ofProcessRun($runId)->exists();
    }

    /**
     * The syntax node of the part of the run that started last, the command a reader means when it names none.
     *
     * @throws ModelNotFoundException
     */
    public static function resolveNewestNodeOf(string $runId): int
    {
        return self::query()->ofProcessRun($runId)->startedLastFirst()->firstOrFail()->syntax_node;
    }

    /**
     * The latest attempt of the part at a syntax node of the run.
     *
     * @throws ModelNotFoundException
     */
    public static function findLatestAttemptAt(ProcessRun $run, int $node): self
    {
        return $run->parts()->atNode($node)->newestAttemptFirst()->firstOrFail();
    }

    // ----------[ Scopes ]----------

    /**
     * The ended parts of a run that no reader assessed yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function endedUnassessedOf(Builder $query, ProcessRun $run): void
    {
        $query->where('process_run_id', $run->id)
            ->where('lifecycle', LifecycleStatus::Ended->value)
            ->whereDoesntHave('assessments');
    }

    /**
     * The parts of the runs.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, int|string>  $ids  the runs' keys
     */
    #[Scope]
    protected function ofRuns(Builder $query, array $ids): void
    {
        $query->whereIn('process_run_id', $ids);
    }

    /**
     * The parts that ran the operation.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofOperation(Builder $query, string $operation): void
    {
        $query->where('operation', $operation);
    }

    /**
     * The parts that ran the syntax node.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function atNode(Builder $query, int $node): void
    {
        $query->where('syntax_node', $node);
    }

    /**
     * The parts newest attempt first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestAttemptFirst(Builder $query): void
    {
        $query->orderByDesc('attempt');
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
     * The part that was queued last first.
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
     * The part runs that committed output since a moment, the newest first: the ones a live reader may still be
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
     * The part runs by their syntax node, then their attempt.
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
     * The part runs, the latest attempt first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastAttemptFirst(Builder $query): void
    {
        $query->orderByDesc('attempt');
    }
}
