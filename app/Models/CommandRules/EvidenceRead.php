<?php

declare(strict_types=1);

namespace App\Models\CommandRules;

use App\CommandRules\Enums\EvidenceSource;
use App\Concerns\BoundedReads;
use App\Concerns\InsertsRowSets;
use App\Concerns\Linkable;
use App\Models\Runs\ProcessOutput;
use App\Models\Runs\ProcessRun;
use App\Models\Support\JournalModel;
use App\Models\Support\ProjectMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use App\Values\EvidenceRange;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $project_id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $process_run_id
 * @property string $part_run_id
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
    use InsertsRowSets;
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
     * Records the reader's read of each range of the run, in one insert.
     *
     * @param  list<EvidenceRange>  $ranges
     * @return list<string> the ids of the rows written
     */
    public static function createMany(ProcessRun $run, ActorReference $reader, array $ranges): array
    {
        $reads = array_map(function (EvidenceRange $range) use ($run, $reader): self {
            $read = new self();
            $read->project_id = $run->project_id;
            $read->actor_type = $reader->type;
            $read->actor_id = $reader->id;
            $read->process_run_id = $run->id;
            $read->part_run_id = $range->partRunId;
            $read->source = $range->source;
            $read->first_byte = $range->firstByte;
            $read->end_byte = $range->endByte;

            return $read;
        }, $ranges);

        $inserted = self::insertRows($reads);
        $run->noteReadBy($reader);

        return $inserted;
    }

    // ----------[ Queries ]----------

    /**
     * Whether the agent read the output of one of its runs that went on past its wait under a number, after that run
     * ended: the preview its moved-on reply showed does not count.
     */
    public static function hasEndedNumberedReadBy(string $agentId): bool
    {
        return self::query()->withoutGlobalScopes()->byActorId($agentId)->ofEndedNumberedRuns()->exists();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byActorId(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * The reads made after their run's outcome was recorded, of runs that took an output number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofEndedNumberedRuns(Builder $query): void
    {
        $query->whereIn('process_run_id', ProcessOutput::query()->withoutGlobalScopes()->select('process_run_id'))
            ->whereExists(fn ($outcomes) => $outcomes->from('run_outcomes')
                ->whereColumn('run_outcomes.run_id', 'evidence_reads.process_run_id')
                ->whereColumn('evidence_reads.read_at', '>=', 'run_outcomes.created_at'));
    }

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
