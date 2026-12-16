<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\RootModel;
use Domain\Toolkits\Dto\BuildRequest;
use Domain\Toolkits\Enums\BuildStatus;
use Domain\Toolkits\Events\ToolkitBuildChanged;
use Domain\Toolkits\Models\Concerns\Api\ToolkitBuildRelationApi;
use Domain\Toolkits\Resources\ToolkitBuildResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The build of one saved choice of a profile for one target: its status, the attempt in hand and the one whose image
 * starts may use, with every attempt and program check it made.
 *
 * @property string $id
 * @property string $profile_id
 * @property int $choice_version
 * @property string $target_digest
 * @property string $profile_name
 * @property string $selection_digest
 * @property array<string,mixed> $target
 * @property BuildStatus $status
 * @property int $version
 * @property Option<int> $active_attempt
 * @property Option<int> $published_attempt
 * @property int $recoveries
 * @property Option<string> $queued_at
 * @property string $availability
 * @property string $last_line
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, ToolkitAttempt> $attempts
 * @property-read int|null $attempts_count
 * @property-read Collection<int, ToolkitCheck> $checks
 * @property-read int|null $checks_count
 * @property-read ToolkitSelection $selection
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forChoice(int $choiceVersion, string $targetDigest)
 * @method static \App\Engine\Domains\ModelQuery<static> forProfile(string $profileId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> problems()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withProof(string $proofDigest)
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_builds')]
final class ToolkitBuild extends RootModel
{
    use ToolkitBuildRelationApi;

    /**
     * @var array<string, int|string>
     */
    protected $attributes = [
        'version' => 1,
        'recoveries' => 0,
        'availability' => 'absent',
        'last_line' => '',
    ];

    /**
     * @column status \Domain\Toolkits\Enums\BuildStatus
     * @column target array<string,mixed>
     * @column active_attempt \PhpOption\Option<int>
     * @column published_attempt \PhpOption\Option<int>
     * @column queued_at \PhpOption\Option<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'choice_version' => 'integer',
            'target' => 'array',
            'status' => BuildStatus::class,
            'version' => 'integer',
            'active_attempt' => OptionCast::class,
            'published_attempt' => OptionCast::class,
            'recoveries' => 'integer',
            'queued_at' => OptionCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A queued build of the request, waiting for a worker.
     */
    public static function create(BuildRequest $request): self
    {
        $build = new self();

        $build->profile_id = $request->profileId;
        $build->profile_name = $request->profileName;
        $build->choice_version = $request->choiceVersion;
        $build->selection_digest = $request->selectionDigest;
        $build->target = $request->target->toArray();
        $build->target_digest = $request->targetDigest;
        $build->status = BuildStatus::Queued;
        $build->queued_at = new Some(now()->toIso8601String());

        $build->save();

        $build->raise(new ToolkitBuildChanged($build->id, $build->version, $build->status));

        return $build;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitBuildResource
    {
        return ToolkitBuildResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The selection of the profile the build is for, also once it is retired.
     *
     * @return BelongsTo<ToolkitSelection, $this>
     */
    public function selection(): BelongsTo
    {
        return $this->belongsTo(ToolkitSelection::class, 'profile_id', 'profile_id');
    }

    /**
     * Every attempt of the build.
     *
     * @return HasMany<ToolkitAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ToolkitAttempt::class);
    }

    /**
     * Every program check of every attempt of the build.
     *
     * @return HasMany<ToolkitCheck, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(ToolkitCheck::class);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the builds to those of the profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forProfile(Builder $query, string $profileId): void
    {
        $query->where('profile_id', $profileId);
    }

    /**
     * Limits the builds to the one of the choice's version and target.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forChoice(Builder $query, int $choiceVersion, string $targetDigest): void
    {
        $query->where('choice_version', $choiceVersion)->where('target_digest', $targetDigest);
    }

    /**
     * Limits the builds to those not ended: queued, building or checking.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notEnded(Builder $query): void
    {
        $query->whereIn('status', [
            BuildStatus::Queued,
            BuildStatus::Building,
            BuildStatus::Checking,
        ]);
    }

    /**
     * Limits the builds to those that ended failed or interrupted.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function problems(Builder $query): void
    {
        $query->whereIn('status', [
            BuildStatus::Failed,
            BuildStatus::Interrupted,
        ]);
    }

    /**
     * Limits the builds to the one an attempt of which has the proof.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withProof(Builder $query, string $proofDigest): void
    {
        $query->whereHas(
            'attempts',
            static fn (Builder $attempts): Builder => $attempts->where('proof_digest', $proofDigest),
        );
    }
}
