<?php

declare(strict_types=1);

namespace Domain\Machines\Models;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use Domain\Machines\Enums\MachineProgramState;
use Domain\Machines\Events\MachineProgramKept;
use Domain\Machines\Resources\MachineProgramResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * The release digests the journal computed independently of the connection service.
 *
 * @property string $id
 * @property string $version
 * @property string|null $list_digest
 * @property array<array-key, mixed> $digests
 * @property MachineProgramState $state
 * @property string|null $reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('machine_programs')]
final class MachineProgram extends RootModel
{
    /**
     * The least time between two fetches of a release that was refused.
     */
    private const int RETRY_PAUSE_SECONDS = 60;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'digests' => 'array',
            'state' => MachineProgramState::class,
        ];
    }

    /**
     * Records the requested version and returns whether it still needs fetching.
     */
    public static function needsFetch(string $version): bool
    {
        return self::startFetch($version) || self::kept($version)->isEmpty();
    }

    /**
     * The verified release of this version, if the journal has it.
     *
     * @param  string  $version
     * @return Option<self>
     */
    public static function kept(string $version): Option
    {
        return self::query()->where('version', $version)->where('state', MachineProgramState::Kept)->option();
    }

    /**
     * Reserves the first fetch of a version by inserting its unique row.
     */
    public static function startFetch(string $version): bool
    {
        $now = now();

        return self::query()->insertOrIgnore([
            'id' => (string) Str::ulid(),
            'version' => $version,
            'state' => MachineProgramState::Fetching->value,
            'created_at' => $now,
            'updated_at' => $now,
        ]) === 1;
    }

    /**
     * Whether the last fetch of the version ended without keeping the release.
     */
    public static function isRefused(string $version): bool
    {
        return self::refused($version)->exists();
    }

    /**
     * The refused release of the version.
     *
     * @param  string  $version
     * @return ModelQuery<self>
     */
    public static function refused(string $version): ModelQuery
    {
        return self::query()->where('version', $version)->where('state', MachineProgramState::Refused);
    }

    /**
     * Reserves another fetch of a refused release once a pause has passed since it was refused.
     */
    public static function retryRefused(string $version): bool
    {
        return self::query()
            ->where('version', $version)
            ->where('state', MachineProgramState::Refused)
            ->where('updated_at', '<=', now()->subSeconds(self::RETRY_PAUSE_SECONDS))
            ->update(['state' => MachineProgramState::Fetching]) === 1;
    }

    /**
     * Reserves another fetch of a refused release without any pause, for a person who asks for it.
     */
    public static function retryRefusedNow(string $version): bool
    {
        return self::query()
            ->where('version', $version)
            ->where('state', MachineProgramState::Refused)
            ->update(['state' => MachineProgramState::Fetching]) === 1;
    }

    /**
     * Keeps the digests together after verification and leaves any verified copy in place.
     *
     * @param  string  $version
     * @param  string  $listDigest
     * @param  array<string, string>  $digests
     */
    public static function keep(string $version, string $listDigest, array $digests): void
    {
        $kept = self::query()
            ->where('version', $version)
            ->where('state', '!=', MachineProgramState::Kept)
            ->update([
                'list_digest' => $listDigest,
                'digests' => json_encode($digests, JSON_THROW_ON_ERROR),
                'state' => MachineProgramState::Kept,
                'reason' => null,
            ]);

        if ($kept === 1) {
            self::query()->where('version', $version)->firstOrFail()->raise(new MachineProgramKept($version));
        }
    }

    /**
     * Records the refusal while leaving a concurrent successful fetch in place.
     */
    public static function refuse(string $version, string $reason): void
    {
        self::query()
            ->where('version', $version)
            ->where('state', '!=', MachineProgramState::Kept)
            ->update([
                'reason' => $reason,
                'state' => MachineProgramState::Refused,
            ]);
    }

    #[Override]
    public function asResource(): MachineProgramResource
    {
        return MachineProgramResource::from($this);
    }
}
