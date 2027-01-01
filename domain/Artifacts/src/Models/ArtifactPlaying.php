<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Dto\ScreenOutcome;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Resources\ArtifactPlayingResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * The playing file of a version, made once somebody asks to play it: all its screens in one file.
 *
 * @property string $id
 * @property string $version_id
 * @property ScreenState $state
 * @property ClearableOption<string> $rules
 * @property ClearableOption<string> $file_digest
 * @property int|null $file_size
 * @property ClearableOption<string> $reason
 * @property ClearableOption<string> $claim_id
 * @property Carbon|null $claimed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forFiles(list<string> $digests)
 * @method static \App\Engine\Domains\ModelQuery<static> forVersion(string $versionId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('artifact_playings')]
final class ArtifactPlaying extends RootModel
{
    /**
     * After how many minutes a file that is still not made counts as lost by its worker.
     */
    private const int LOST_MINUTES = 3;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'state' => ScreenState::class,
            'rules' => ClearableOption::class,
            'file_digest' => ClearableOption::class,
            'reason' => ClearableOption::class,
            'claim_id' => ClearableOption::class,
            'claimed_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The playing file of the version, one that waits when nobody asked for it before; true when it was made now.
     *
     * @param  string  $versionId
     * @return array{self, bool}
     */
    public static function openFor(string $versionId): array
    {
        $added = self::query()->insertOrIgnore([
            'id' => (string) Str::ulid(),
            'version_id' => $versionId,
            'state' => ScreenState::Waiting->value,
            'created_at' => CarbonImmutable::now(),
            'updated_at' => CarbonImmutable::now(),
        ]);

        return [self::query()->forVersion($versionId)->firstOrFail(), $added === 1];
    }

    // ----------[ Mutations ]----------

    /**
     * Lets the file wait again when another writer made it, or its worker was lost; false when nothing has to be made.
     */
    public function waitAgain(string $rules): bool
    {
        if (! $this->hasOtherRules($rules) && ! $this->isLost()) {
            return false;
        }

        return self::query()->whereKey($this->id)->where('state', $this->state)->update([
            'state' => ScreenState::Waiting,
            'rules' => null,
            'file_digest' => null,
            'file_size' => null,
            'reason' => null,
            'claim_id' => null,
            'claimed_at' => null,
        ]) === 1;
    }

    /**
     * Whether a completed screen used other rules.
     */
    private function hasOtherRules(string $rules): bool
    {
        return $this->isDone() && $this->rules->filter(static fn (string $made): bool => $made === $rules)->isEmpty();
    }

    /**
     * Whether it is lost.
     */
    private function isLost(): bool
    {
        return ! $this->isDone() && $this->updated_at < CarbonImmutable::now()->subMinutes(self::LOST_MINUTES);
    }

    /**
     * Whether it is done.
     */
    private function isDone(): bool
    {
        return in_array($this->state, [ScreenState::Shown, ScreenState::NotShown], true);
    }

    /**
     * Gives the claim the file of the version, only while it waits.
     */
    public static function claim(string $versionId, string $claimId): bool
    {
        return self::query()->forVersion($versionId)->where('state', ScreenState::Waiting)->update([
            'state' => ScreenState::Writing,
            'claim_id' => $claimId,
            'claimed_at' => CarbonImmutable::now(),
        ]) === 1;
    }

    /**
     * Keeps what came of the file, only while the claim still holds it; false when it does not.
     */
    public function record(ScreenOutcome $outcome, string $claimId, string $rules): bool
    {
        $isShown = $outcome->fileDigest->isDefined();

        return self::query()->whereKey($this->id)->where('claim_id', $claimId)->where('state', ScreenState::Writing)
            ->update([
                'state' => $isShown ? ScreenState::Shown : ScreenState::NotShown,
                'rules' => $outcome->isRemembered ? $rules : null,
                'file_digest' => $outcome->fileDigest->getOrElse(null),
                'file_size' => $isShown ? $outcome->fileSize : null,
                'reason' => $outcome->reason->getOrElse(null),
                'claim_id' => null,
            ]) === 1;
    }

    // ----------[ Getters ]----------

    /**
     * When the file was made or found impossible to make; none while somebody still has to.
     *
     * @return Option<CarbonImmutable>
     */
    public function finishedAt(): Option
    {
        return Option::fromValue($this->updated_at)
            ->filter(fn (): bool => $this->isDone())
            ->map(static fn (Carbon $time): CarbonImmutable => $time->toImmutable());
    }

    /**
     * The finished file by its digest, only when the writer of the number made it.
     *
     * @param  string  $rules
     * @return Option<string>
     */
    public function fileMadeBy(string $rules): Option
    {
        $isMadeByNow = $this->rules->filter(static fn (string $made): bool => $made === $rules)->isDefined();

        if ($isMadeByNow) {
            foreach ($this->file_digest as $digest) {
                return new Some($digest);
            }
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactPlayingResource
    {
        return ArtifactPlayingResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the files to that of the version.
     *
     * @param  Builder<self>  $query
     * @param  string  $versionId
     */
    #[Scope]
    protected function forVersion(Builder $query, string $versionId): void
    {
        $query->where('version_id', $versionId);
    }

    /**
     * Limits the files to those of the digests.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $digests
     */
    #[Scope]
    protected function forFiles(Builder $query, array $digests): void
    {
        $query->whereIn('file_digest', $digests);
    }
}
