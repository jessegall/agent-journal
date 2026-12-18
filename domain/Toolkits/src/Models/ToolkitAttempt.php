<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\AttemptOutcomeData;
use Domain\Toolkits\Data\RecordAttemptStepData;
use Domain\Toolkits\Dto\AttemptObservation;
use Domain\Toolkits\Dto\BoundedProgramOutput;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Models\Concerns\Api\ToolkitAttemptRelationApi;
use Domain\Toolkits\Resources\ToolkitAttemptResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One attempt at a build by one worker: the hash of its lease, the release it ran under, the steps it installed, the
 * image it made and the digest of its whole proof.
 *
 * @property string $id
 * @property string $toolkit_build_id
 * @property int $number
 * @property-read ClearableOption<string> $lease_hash
 * @property-write string|Option<string> $lease_hash
 * @property-read ClearableOption<string> $lease_until
 * @property-write string|Option<string> $lease_until
 * @property string $release
 * @property-read ClearableOption<string> $observed_target
 * @property-write string|Option<string> $observed_target
 * @property string $stage
 * @property list<string> $steps
 * @property list<string> $artifact_refs
 * @property-read ClearableOption<string> $image_digest
 * @property-write string|Option<string> $image_digest
 * @property-read ClearableOption<string> $proof_digest
 * @property-write string|Option<string> $proof_digest
 * @property BuildStatus $status
 * @property string $tail
 * @property int $dropped_bytes
 * @property int $dropped_lines
 * @property Carbon $started_at
 * @property-read ClearableOption<string> $ended_at
 * @property-write string|Option<string>|\DateTimeInterface $ended_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ToolkitBuild $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_attempts')]
#[SequenceNumber('number')]
final class ToolkitAttempt extends ChildModel
{
    use ToolkitAttemptRelationApi;

    /**
     * The lease seconds.
     */
    private const int LEASE_SECONDS = 1860;

    /**
     * @var array<string, int|string|BuildStatus>
     */
    protected $attributes = [
        'stage' => '',
        'steps' => '[]',
        'artifact_refs' => '[]',
        'tail' => '',
        'dropped_bytes' => 0,
        'dropped_lines' => 0,
        'status' => BuildStatus::Building,
    ];

    /**
     * @column lease_hash \App\Engine\Options\ClearableOption<string>
     * @column lease_until \App\Engine\Options\ClearableOption<string>
     * @column observed_target \App\Engine\Options\ClearableOption<string>
     * @column steps list<string>
     * @column artifact_refs list<string>
     * @column image_digest \App\Engine\Options\ClearableOption<string>
     * @column proof_digest \App\Engine\Options\ClearableOption<string>
     * @column status \Domain\Toolkits\Enums\BuildStatus
     * @column ended_at \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'lease_hash' => ClearableOption::class,
            'lease_until' => ClearableOption::class,
            'observed_target' => ClearableOption::class,
            'steps' => 'array',
            'artifact_refs' => 'array',
            'image_digest' => ClearableOption::class,
            'proof_digest' => ClearableOption::class,
            'status' => BuildStatus::class,
            'dropped_bytes' => 'integer',
            'dropped_lines' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its build, as the attempt of the number a worker claimed, holding the hash of its secret and a lease
     * until the work's time is up.
     */
    public static function create(ToolkitBuild $build, AttemptObservation $claim): self
    {
        $attempt = new self();

        $attempt->setToolkitBuild($build);

        $attempt->fillColumnsFrom($claim, 'release');
        $attempt->lease_hash = $claim->secretHash();
        $attempt->lease_until = now()->addSeconds(self::LEASE_SECONDS)->toIso8601String();
        $attempt->started_at = now();

        $attempt->save();

        return $attempt;
    }

    // ----------[ Mutations ]----------

    /**
     * Notes an install step the worker finished.
     */
    public function recordStep(RecordAttemptStepData $data): void
    {
        $this->steps = [
            ...$this->steps,
            $data->step,
        ];

        $this->save();
    }

    /**
     * Ends the attempt without a result, as its worker stopped; the checks it made stay.
     */
    public function interrupt(): void
    {
        $this->status = BuildStatus::Interrupted;
        $this->ended_at = now();

        $this->lease_until->clear();

        $this->save();
    }

    /**
     * Saves how the attempt ended and when with the end of what it printed, and gives up its lease.
     */
    public function finish(AttemptOutcomeData $outcome, BoundedProgramOutput $output): void
    {
        $this->fillFromData($output);
        $this->fillColumnsFrom($outcome, 'status', 'imageDigest', 'proofDigest');
        $this->ended_at = now();

        $this->lease_until->clear();

        $this->save();
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ToolkitBuild, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(ToolkitBuild::class, 'toolkit_build_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the observation comes from the worker holding this attempt: the attempt is open, its lease has not run
     * out, the release is the one it ran under and the secret matches its hash.
     */
    public function owns(AttemptObservation $observation, string $release): bool
    {
        $isOpen = $this->ended_at->isEmpty();
        $isLeased = $this->lease_until->filter(static fn (string $until): bool => now()->lt($until))->isDefined();
        $isHolder = hash_equals($this->lease_hash->getOrElse(''), $observation->secretHash());

        return $isOpen && $isLeased && $this->isSameRelease($observation, $release) && $isHolder;
    }

    /**
     * Whether the time its worker had is up while it never reported an end.
     */
    public function isAbandoned(): bool
    {
        return $this->ended_at->isEmpty()
            && $this->lease_until->filter(static fn (string $until): bool => now()->gte($until))->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitAttemptResource
    {
        return ToolkitAttemptResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Whether it is same release.
     */
    private function isSameRelease(AttemptObservation $observation, string $release): bool
    {
        return $this->release === $release && $observation->release === $release;
    }
}
