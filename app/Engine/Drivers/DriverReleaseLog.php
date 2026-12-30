<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Dto\DriverLock;
use App\Engine\Drivers\Dto\DriverRelease;
use App\Engine\Drivers\Enums\DriverReleaseStatus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;

/**
 * Keeps the releases of each driver the journal found by itself: the one its agents run on, and those that wait, were
 * replaced or did not work.
 */
#[Scoped]
final readonly class DriverReleaseLog
{
    /**
     * The key of the setting that has the journal look for newer releases itself.
     */
    public const string SWITCH = 'engine.newest_drivers';

    /**
     * The table of the releases.
     */
    private const string TABLE = 'driver_releases';

    /**
     * How long a release waits after it was found: a bad one is mostly taken back within hours.
     */
    private const int WAITING_HOURS = 12;

    /**
     * How long a release that is not current is kept, in days.
     */
    private const int KEPT_DAYS = 60;

    public function __construct(private ConnectionInterface $database, private Settings $settings) {}

    /**
     * Whether the release was found before.
     */
    public function has(string $driver, string $version): bool
    {
        return $this->releaseOf($driver, $version)->exists();
    }

    /**
     * Keeps a release that was found now; one that was found before stays as it is.
     */
    public function keep(string $driver, DriverLock $lock): void
    {
        $this->database->table(self::TABLE)->insertOrIgnore([
            'id' => (string) Str::ulid(),
            'driver' => $driver,
            'version' => $lock->version,
            'package_json' => $lock->packageJson,
            'package_lock' => $lock->packageLock,
            'status' => DriverReleaseStatus::Found->value,
            'created_at' => CarbonImmutable::now(),
            'updated_at' => CarbonImmutable::now(),
        ]);
    }

    /**
     * The release the driver's agents run on; none while they run on the one that ships with the journal, as they always
     * do when a user turned the setting off.
     *
     * @param  string  $driver
     * @return Option<DriverLock>
     */
    public function current(string $driver): Option
    {
        if (! $this->settings->isOn(self::SWITCH)) {
            return new None();
        }

        return self::lockIn($this->withStatus($driver, DriverReleaseStatus::Current));
    }

    /**
     * The names of the models the release in use lists itself; nothing while the driver's agents run on the one that
     * ships with the journal.
     *
     * @param  string  $driver
     * @return list<string>
     */
    public function currentModels(string $driver): array
    {
        if (! $this->settings->isOn(self::SWITCH)) {
            return [];
        }

        $models = $this->withStatus($driver, DriverReleaseStatus::Current)->value('models');

        return Option::fromValue($models)
            ->map(static fn (string $names): array => array_values(json_decode($names, true, flags: JSON_THROW_ON_ERROR)))
            ->getOrElse([]);
    }

    /**
     * The release that was found last, with how far it is; none before the first one.
     *
     * @param  string  $driver
     * @return Option<DriverRelease>
     */
    public function newest(string $driver): Option
    {
        $release = $this->database->table(self::TABLE)
            ->where('driver', $driver)
            ->latest()
            ->first(['version', 'status']);

        return Option::fromValue($release)->map(static fn (object $found): DriverRelease => new DriverRelease(
            $found->version,
            DriverReleaseStatus::from($found->status),
        ));
    }

    /**
     * The release once it waited long enough to be tried; none before that, and none once it was tried.
     *
     * @param  string  $driver
     * @param  string  $version
     * @return Option<DriverLock>
     */
    public function ready(string $driver, string $version): Option
    {
        $waiting = $this->withStatus($driver, DriverReleaseStatus::Found)
            ->where('version', $version)
            ->where('created_at', '<=', CarbonImmutable::now()->subHours(self::WAITING_HOURS));

        return self::lockIn($waiting);
    }

    /**
     * Has the driver's agents run on the release from their next start, with the models it lists.
     *
     * @param  string  $driver
     * @param  string  $version
     * @param  list<string>  $models
     */
    public function use(string $driver, string $version, array $models): void
    {
        $listed = ['models' => json_encode($models, JSON_THROW_ON_ERROR)];

        $this->database->transaction(function () use ($driver, $version, $listed): void {
            self::change($this->withStatus($driver, DriverReleaseStatus::Current), DriverReleaseStatus::Replaced);
            self::change($this->releaseOf($driver, $version), DriverReleaseStatus::Current, $listed);
        });
    }

    /**
     * Never tries the release again, for the reason given.
     */
    public function refuse(string $driver, string $version, string $reason): void
    {
        self::change($this->releaseOf($driver, $version), DriverReleaseStatus::Refused, ['refusal' => $reason]);
    }

    /**
     * Lets go of the releases nobody runs on any more.
     */
    public function deleteOld(): void
    {
        $this->database->table(self::TABLE)
            ->where('status', '!=', DriverReleaseStatus::Current->value)
            ->where('updated_at', '<', CarbonImmutable::now()->subDays(self::KEPT_DAYS))
            ->delete();
    }

    /**
     * The one release of the driver with the version.
     */
    private function releaseOf(string $driver, string $version): Builder
    {
        return $this->database->table(self::TABLE)->where('driver', $driver)->where('version', $version);
    }

    /**
     * The releases of the driver that are this far.
     */
    private function withStatus(string $driver, DriverReleaseStatus $status): Builder
    {
        return $this->database->table(self::TABLE)->where('driver', $driver)->where('status', $status->value);
    }

    /**
     * Sets how far the releases are.
     *
     * @param  Builder  $releases
     * @param  DriverReleaseStatus  $status
     * @param  array<string, string>  $details
     */
    private static function change(Builder $releases, DriverReleaseStatus $status, array $details = []): void
    {
        $releases->update([
            'status' => $status->value,
            'updated_at' => CarbonImmutable::now(),
            ...$details,
        ]);
    }

    /**
     * The lock of the release the query finds.
     *
     * @param  Builder  $releases
     * @return Option<DriverLock>
     */
    private static function lockIn(Builder $releases): Option
    {
        $found = $releases->first(['package_json', 'package_lock']);

        return Option::fromValue($found)->map(static fn (object $release): DriverLock => DriverLock::of(
            $release->package_json,
            $release->package_lock,
        ));
    }
}
