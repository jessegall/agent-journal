<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Sessions\Models\Concerns\Api\DriverRunSubjectRelationApi;
use App\Engine\Sessions\Resources\DriverRunSubjectResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One more subject a run counts for, kept as a row of its own so that adding it meets no write of the run.
 *
 * @property string $id
 * @property string $driver_run_id
 * @property string $subject
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DriverRun $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('driver_run_subjects')]
final class DriverRunSubject extends ChildModel
{
    use DriverRunSubjectRelationApi;

    // ----------[ Constructors ]----------

    /**
     * Keeps the subjects for the run in one write; one that is there already stays as it is.
     *
     * @param  DriverRun  $run
     * @param  list<string>  $subjects
     * @return void
     */
    public static function keepMany(DriverRun $run, array $subjects): void
    {
        $rows = array_map(self::rowFor($run, ?), $subjects);

        new self()->newQuery()->insertOrIgnore($rows);
    }

    // ----------[ Relations ]----------

    /**
     * The run that counts for the subject.
     *
     * @return BelongsTo<DriverRun, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(DriverRun::class, 'driver_run_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DriverRunSubjectResource
    {
        return DriverRunSubjectResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The row that keeps the subject for the run.
     *
     * @param  DriverRun  $run
     * @param  string  $subject
     * @return array<string, mixed>
     */
    private static function rowFor(DriverRun $run, string $subject): array
    {
        $kept = new self();

        $kept->setDriverRun($run);

        $kept->subject = $subject;

        $kept->setUniqueIds();

        $kept->updateTimestamps();

        return $kept->getAttributes();
    }
}
