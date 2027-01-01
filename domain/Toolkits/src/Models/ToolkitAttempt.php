<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\OpenConnections;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonInterface;
use Domain\Toolkits\Data\AttemptOutcomeData;
use Domain\Toolkits\Data\RecordAttemptStepData;
use Domain\Toolkits\Data\SealData;
use Domain\Toolkits\Dto\BoundedProgramOutput;
use Domain\Toolkits\Dto\BuildWorker;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Models\Concerns\Api\ToolkitAttemptRelationApi;
use Domain\Toolkits\Resources\ToolkitAttemptResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One attempt at a build by one worker: the hash of its lease, the worker's connection to the database, the release it
 * ran under, the steps it installed, the image it made and the digest of its whole proof.
 *
 * @property string $id
 * @property string $toolkit_build_id
 * @property int $number
 * @property ClearableOption<string> $lease_hash
 * @property ClearableOption<string> $lease_until
 * @property string $release
 * @property ClearableOption<string> $observed_target
 * @property list<string> $steps
 * @property list<string> $artifact_refs
 * @property ClearableOption<string> $image_digest
 * @property ClearableOption<string> $proof_digest
 * @property BuildStatus $status
 * @property ClearableOption<string> $tail
 * @property int $dropped_bytes
 * @property int $dropped_lines
 * @property Carbon $started_at
 * @property ClearableOption<string> $ended_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $worker_connection
 * @property ClearableOption<string> $seal_digest
 * @property ClearableOption<string> $seal_paths
 * @property-read ToolkitBuild $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutWorkerAt(\Carbon\CarbonInterface $time)
 *
 * @mixin \Eloquent
 */
#[SequenceNumber('number')]
#[Table('toolkit_attempts')]
final class ToolkitAttempt extends ChildModel
{
    use MatchesNumber;
    use ToolkitAttemptRelationApi;

    private const int LEASE_SECONDS = 1860;

    /**
     * @var array<string, int|string|BuildStatus>
     */
    protected $attributes = [
        'steps' => '[]',
        'artifact_refs' => '[]',
        'dropped_bytes' => 0,
        'dropped_lines' => 0,
        'status' => BuildStatus::Building,
    ];

    /**
     * @column lease_hash \App\Engine\Options\ClearableOption<string>
     * @column lease_until \App\Engine\Options\ClearableOption<string>
     * @column worker_connection \App\Engine\Options\ClearableOption<string>
     * @column observed_target \App\Engine\Options\ClearableOption<string>
     * @column steps list<string>
     * @column artifact_refs list<string>
     * @column image_digest \App\Engine\Options\ClearableOption<string>
     * @column seal_digest \App\Engine\Options\ClearableOption<string>
     * @column seal_paths \App\Engine\Options\ClearableOption<string>
     * @column proof_digest \App\Engine\Options\ClearableOption<string>
     * @column status \Domain\Toolkits\Enums\BuildStatus
     * @column tail \App\Engine\Options\ClearableOption<string>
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
            'worker_connection' => ClearableOption::class,
            'observed_target' => ClearableOption::class,
            'steps' => 'array',
            'artifact_refs' => 'array',
            'image_digest' => ClearableOption::class,
            'seal_digest' => ClearableOption::class,
            'seal_paths' => ClearableOption::class,
            'proof_digest' => ClearableOption::class,
            'status' => BuildStatus::class,
            'tail' => ClearableOption::class,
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
     *
     * @param  ToolkitBuild  $build
     * @param  BuildWorker  $worker
     * @return self
     */
    public static function create(ToolkitBuild $build, BuildWorker $worker): self
    {
        $attempt = new self();

        $attempt->setToolkitBuild($build);

        $attempt->release = $worker->release;
        $attempt->worker_connection = $worker->connection;

        $attempt->lease_hash = $worker->secretHash();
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
        $this->steps = [...$this->steps, $data->step];

        $this->save();
    }

    /**
     * Saves the image with the seal it has now in place of the one the attempt made.
     */
    public function seal(SealData $data): void
    {
        $this->image_digest = new Some($data->imageDigest);
        $this->seal_digest = new Some($data->sealDigest);
        $this->seal_paths = new Some($data->sealPaths);

        $this->save();
    }

    /**
     * Ends the attempt without a result, as its worker stopped; the checks it made stay.
     *
     * @param  Option<string>  $reason  what a user reads of it, when the build does not go on
     */
    public function interrupt(Option $reason = new None()): void
    {
        foreach ($reason as $text) {
            $this->tail = $text;
        }

        $this->status = BuildStatus::Interrupted;
        $this->ended_at = now();

        $this->lease_until->clear();

        $this->save();
    }

    /**
     * Saves how the attempt ended and when with the end of what it printed, and gives up its lease.
     *
     * @param  AttemptOutcomeData  $outcome
     * @param  Option<BoundedProgramOutput>  $output
     * @return void
     */
    public function finish(AttemptOutcomeData $outcome, Option $output = new None()): void
    {
        foreach ($output as $printed) {
            $this->fillFromData($printed);
        }

        $this->status = $outcome->status;
        $this->image_digest = $outcome->imageDigest;
        $this->seal_digest = $outcome->sealDigest;
        $this->seal_paths = $outcome->sealPaths;
        $this->proof_digest = $outcome->proofDigest;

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
     * Whether the worker holds this attempt: the attempt is open, its lease has not run out, the release is the one it
     * ran under and the secret matches its hash.
     */
    public function isHeldBy(BuildWorker $worker, string $release): bool
    {
        $isOpen = $this->ended_at->isEmpty();
        $isLeased = $this->lease_until->filter(static fn (string $until): bool => now()->lt($until))->isDefined();
        $secretHash = $worker->secretHash();

        $isHolder = $this->lease_hash
            ->filter(hash_equals(?, $secretHash))
            ->isDefined();

        return $isOpen && $isLeased && $this->isSameRelease($worker, $release) && $isHolder;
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
     * Whether the attempt and what was seen are both of this release.
     */
    private function isSameRelease(BuildWorker $worker, string $release): bool
    {
        return $this->release === $release && $worker->release === $release;
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the attempts that never ended and nobody works on at the time: the worker lost its connection to the
     * database, as it does when it dies, or its time is up.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function withoutWorkerAt(Builder $query, CarbonInterface $time): void
    {
        $openNames = new OpenConnections($query->getConnection())->names();

        $query->whereNull('ended_at')->where(static function (Builder $gone) use ($time, $openNames): void {
            $gone->where('lease_until', '<=', $time)->orWhereNotIn('worker_connection', $openNames);
        });
    }
}
