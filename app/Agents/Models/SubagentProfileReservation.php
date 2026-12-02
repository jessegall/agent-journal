<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Agents\Events\SubagentProfileReleased;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Concerns\InsertsAbsentRows;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one delegated job that holds a profile running one at a time, until its child is cleaned up.
 *
 * @property string $id
 * @property string $profile_key
 * @property string $job_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
final class SubagentProfileReservation extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use InsertsAbsentRows;
    use Linkable;

    // ----------[ Constructors ]----------

    /**
     * Holds the profile for the job and answers whether it did: a profile another job holds stays with it.
     */
    public static function create(SubagentJob $job, string $profileKey): bool
    {
        $reservation = new self();
        $reservation->profile_key = $profileKey;
        $reservation->job_id = $job->id;

        return $reservation->insertIfAbsent();
    }

    // ----------[ Mutations ]----------

    /**
     * The job's child is cleaned up, so the profile is free for the next job.
     */
    public function release(): void
    {
        $this->delete();
        $this->raise(new SubagentProfileReleased($this->profile_key, $this->job_id));
    }

    // ----------[ Queries ]----------

    public static function findOfJob(string $jobId): self|null
    {
        return self::query()->ofJob($jobId)->first();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofJob(Builder $query, string $jobId): void
    {
        $query->where('job_id', $jobId);
    }
}
