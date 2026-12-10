<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Processes\Dtos\CapturedChunk;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Resources\OutputChunkResource;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Deprecated\Processes\Models\SegmentRun;

/**
 * @property string $id
 * @property string $segment_run_id
 * @property OutputStream $stream
 * @property int $offset
 * @property int $length
 * @property string $checksum
 * @property CarbonImmutable $captured_at
 * @property string $storage_path
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read SegmentRun $segmentRun
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class OutputChunk extends JournalModel
{
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stream' => OutputStream::class,
            'offset' => 'integer',
            'length' => 'integer',
            'captured_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The record of a captured chunk written to the spool at its offset in its stream.
     */
    public static function create(SegmentRun $segment, CapturedChunk $chunk, int $offset, string $storagePath): self
    {
        $outputChunk = new self();
        $outputChunk->setCapture($segment, $chunk, $offset, $storagePath);
        $outputChunk->save();

        return $outputChunk;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): OutputChunkResource
    {
        return OutputChunkResource::from($this);
    }

    // ----------[ Internals ]----------

    private function setCapture(SegmentRun $segment, CapturedChunk $chunk, int $offset, string $storagePath): void
    {
        $this->segment_run_id = $segment->id;
        $this->stream = $chunk->stream;
        $this->offset = $offset;
        $this->length = strlen($chunk->bytes);
        $this->checksum = hash('sha256', $chunk->bytes);
        $this->captured_at = $chunk->capturedAt;
        $this->storage_path = $storagePath;
    }

    // ----------[ Scopes ]----------

    /**
     * The chunks after the id, in the order of their ids.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function afterId(Builder $query, string $id): void
    {
        $query->where('id', '>', $id)->orderBy('id');
    }

    /**
     * The chunks stream by stream, each in the order of its offset.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inStreamOrder(Builder $query): void
    {
        $query->orderBy('stream')->orderBy('offset');
    }

    /**
     * The rows of the given segment run.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSegmentRun(Builder $query, string $runId): void
    {
        $query->where('segment_run_id', $runId);
    }

    /**
     * The rows of the given stream.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStream(Builder $query, OutputStream $stream): void
    {
        $query->where('stream', $stream);
    }

    /**
     * The rows of any of the given segment runs.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>|Builder<covariant Model>|Closure  $ids
     */
    #[Scope]
    protected function ofSegmentRuns(Builder $query, array|Builder|Closure $ids): void
    {
        $query->whereIn('segment_run_id', $ids);
    }

    /**
     * The rows by offset descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byOffsetDescending(Builder $query): void
    {
        $query->orderByDesc('offset');
    }

    /**
     * The chunks at or past the offset.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromOffset(Builder $query, int $offset): void
    {
        $query->where('offset', '>=', $offset);
    }

    /**
     * The chunks that hold any byte of the range from the first byte up to, not including, the end byte.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function meetingRange(Builder $query, int $firstByte, int $endByte): void
    {
        $query->where('offset', '<', $endByte)->whereSumAbove(['offset', 'length'], $firstByte);
    }

    /**
     * The segment run the record belongs to.
     *
     * @return BelongsTo<SegmentRun, $this>
     */
    public function segmentRun(): BelongsTo
    {
        return $this->belongsTo(SegmentRun::class, 'segment_run_id');
    }
}
