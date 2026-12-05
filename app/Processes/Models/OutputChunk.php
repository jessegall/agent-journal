<?php

declare(strict_types=1);

namespace App\Processes\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Processes\Dtos\CapturedChunk;
use App\Processes\Enums\OutputStream;
use App\Processes\Resources\OutputChunkResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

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
 *
 * @mixin \Eloquent
 */
final class OutputChunk extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * The most chunks one page of a pass over every chunk holds.
     */
    private const int PAGE_SIZE_LIMIT = 500;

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
    public static function create(CapturedChunk $chunk, int $offset, string $storagePath): self
    {
        $outputChunk = new self();
        $outputChunk->setCapture($chunk, $offset, $storagePath);
        $outputChunk->save();

        return $outputChunk;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): OutputChunkResource
    {
        return OutputChunkResource::from($this);
    }

    // ----------[ Internals ]----------

    private function setCapture(CapturedChunk $chunk, int $offset, string $storagePath): void
    {
        $this->segment_run_id = $chunk->segment->id;
        $this->stream = $chunk->stream;
        $this->offset = $offset;
        $this->length = strlen($chunk->bytes);
        $this->checksum = hash('sha256', $chunk->bytes);
        $this->captured_at = $chunk->capturedAt;
        $this->storage_path = $storagePath;
    }

    // ----------[ Queries ]----------

    /**
     * The next page of every recorded chunk after the id, in the order of their ids, for a pass over all of them.
     *
     * @return Collection<int, self>
     */
    public static function findPageAfter(string $id): Collection
    {
        return self::query()->afterId($id)->limit(self::PAGE_SIZE_LIMIT)->get();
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
        $query->where('offset', '<', $endByte)->whereRaw('"offset" + "length" > ?', [$firstByte]);
    }
}
