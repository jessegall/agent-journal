<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Models;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Dtos\EvidenceRange;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectMembership;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Enums\EvidenceSource;
use App\Deprecated\Shell\Resources\EvidenceReadResource;
use App\Deprecated\Support\Concerns\InsertsRecordSets;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string|null $project_id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $process_run_id
 * @property string $segment_run_id
 * @property EvidenceSource $source
 * @property int $first_byte
 * @property int $end_byte
 * @property CarbonImmutable $read_at
 * @property-read ProcessRun $processRun
 * @property-read Project|null $project
 * @property-read RecordMetadata $record_metadata
 * @property-read SegmentRun $segmentRun
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class EvidenceRead extends JournalModel implements ProjectOwned
{
    use InsertsRecordSets;
    use Linkable;
    use ProjectMembership;

    public const string CREATED_AT = 'read_at';

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => EvidenceSource::class,
            'first_byte' => 'integer',
            'end_byte' => 'integer',
            'read_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Records the reader's read of each range of the run, in one insert, shown at this revision of its result.
     *
     * @param  list<EvidenceRange>  $ranges
     * @return list<string> the ids of the rows written
     */
    public static function createMany(ProcessRun $run, ActorReference $reader, array $ranges, int $shownRevision): array
    {
        $reads = array_map(function (EvidenceRange $range) use ($run, $reader): self {
            $read = new self();
            $read->recordRange($run, $reader, $range);

            return $read;
        }, $ranges);

        $inserted = self::insertRecords($reads);
        $run->noteReadBy($reader, $shownRevision);

        return $inserted;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): EvidenceReadResource
    {
        return EvidenceReadResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Internals ]----------

    private function recordRange(ProcessRun $run, ActorReference $reader, EvidenceRange $range): void
    {
        $this->project_id = $run->project_id;
        $this->actor_type = $reader->type;
        $this->actor_id = $reader->id;
        $this->process_run_id = $run->id;
        $this->segment_run_id = $range->segmentRunId;
        $this->source = $range->source;
        $this->first_byte = $range->firstByte;
        $this->end_byte = $range->endByte;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRunReadBy(Builder $query, ProcessRun $run, ActorReference $reader): void
    {
        $query->where('process_run_id', $run->id)
            ->where('actor_type', $reader->type)
            ->where('actor_id', $reader->id);
    }

    /**
     * The process run the record belongs to.
     *
     * @return BelongsTo<ProcessRun, $this>
     */
    public function processRun(): BelongsTo
    {
        return $this->belongsTo(ProcessRun::class, 'process_run_id');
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
