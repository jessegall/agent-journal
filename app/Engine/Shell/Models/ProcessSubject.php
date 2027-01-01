<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Shell\Models\Concerns\Api\ProcessSubjectRelationApi;
use App\Engine\Shell\Resources\ProcessSubjectResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One more subject a process counts for, kept as a row of its own so that adding it meets no write of the process.
 *
 * @property string $id
 * @property string $process_id
 * @property string $subject
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Process $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('process_subjects')]
final class ProcessSubject extends ChildModel
{
    use ProcessSubjectRelationApi;

    // ----------[ Constructors ]----------

    /**
     * Keeps the subject for the process; one that is there already stays as it is.
     */
    public static function keep(Process $process, string $subject): self
    {
        $kept = new self();

        $kept->setProcess($process);

        $kept->subject = $subject;

        $kept->setUniqueIds();

        $kept->updateTimestamps();

        $kept->newQuery()->insertOrIgnore($kept->getAttributes());

        return $kept;
    }

    // ----------[ Relations ]----------

    /**
     * The process that counts for the subject.
     *
     * @return BelongsTo<Process, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Process::class, 'process_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProcessSubjectResource
    {
        return ProcessSubjectResource::from($this);
    }
}
