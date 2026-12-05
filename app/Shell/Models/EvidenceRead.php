<?php

declare(strict_types=1);

namespace App\Shell\Models;

use App\Actors\ActorReference;
use App\Agents\Dtos\EvidenceRange;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Processes\Models\ProcessRun;
use App\Projects\Contracts\ProjectOwned;
use App\Records\Contracts\ReadableModel;
use App\Shell\Enums\EvidenceSource;
use App\Shell\Resources\EvidenceReadResource;
use App\Support\Concerns\InsertsRecordSets;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectMembership;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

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
 *
 * @mixin \Eloquent
 */
final class EvidenceRead extends JournalModel implements ProjectOwned, ReadableModel
{
    use BoundedReads;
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
            $read->project_id = $run->project_id;
            $read->actor_type = $reader->type;
            $read->actor_id = $reader->id;
            $read->process_run_id = $run->id;
            $read->segment_run_id = $range->segmentRunId;
            $read->source = $range->source;
            $read->first_byte = $range->firstByte;
            $read->end_byte = $range->endByte;

            return $read;
        }, $ranges);

        $inserted = self::insertRecords($reads);
        $run->noteReadBy($reader, $shownRevision);

        return $inserted;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): EvidenceReadResource
    {
        return EvidenceReadResource::from($this);
    }

    // ----------[ Queries ]----------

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
}
