<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Deprecated\Support\Time\Contracts\ServerClock;
use Domain\Integrations\Data\GithubDeviceAttempt;
use Domain\Integrations\Exceptions\GithubDeviceAttemptsFull;
use Domain\Integrations\Exceptions\GithubDeviceLocksMissing;
use Domain\Integrations\Http\Data\DeviceLoginStatus;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Str;

/**
 * The running GitHub sign-ins of each owner session, sealed in the cache until GitHub's code expires. A scope runs at
 * most two; a connected sign-in keeps its result for two minutes, so a lost reply never connects the account twice.
 *
 * @deprecated
 */
final readonly class GithubDeviceAttemptStore
{
    public const int ACTIVE_ATTEMPT_LIMIT = 2;

    public const int FINISHED_SECONDS = 120;

    private const int SCOPE_SECONDS = 3600;

    private const int LOCK_SECONDS = 15;

    private const int LOCK_WAIT_SECONDS = 3;

    private const int BUSY_WAIT_SECONDS = 1;

    private Repository $cache;

    private LockProvider $locks;

    /**
     * @throws GithubDeviceLocksMissing
     */
    public function __construct(CacheManager $caches, private Encrypter $encrypter, private ServerClock $clock)
    {
        $this->cache = $caches->store();
        $store = $this->cache->getStore();

        if (! $this->isLockProvider($store)) {
            throw GithubDeviceLocksMissing::for($store::class);
        }

        $this->locks = $store;
    }

    /**
     * Keeps a new sign-in in its scope and answers its public id; a third running sign-in is refused.
     *
     * @throws GithubDeviceAttemptsFull
     */
    public function add(string $scope, GithubDeviceAttempt $attempt): string
    {
        return $this->locks->lock(self::scopeKey($scope), self::LOCK_SECONDS)->block(
            self::LOCK_WAIT_SECONDS,
            fn () => $this->addUnderLock($scope, $attempt),
        );
    }

    /**
     * Runs one exchange while it holds the sign-in, so two due calls never both exchange; a held one answers waiting.
     *
     * @param  callable(): DeviceLoginStatus  $exchange
     */
    public function exchange(GithubDeviceAttemptKey $key, callable $exchange): DeviceLoginStatus
    {
        $lock = $this->locks->lock($key->lockKey(), self::LOCK_SECONDS);

        if (! $lock->get()) {
            return DeviceLoginStatus::waiting(self::BUSY_WAIT_SECONDS);
        }

        try {
            return $exchange();
        } finally {
            $lock->release();
        }
    }

    public function attempt(GithubDeviceAttemptKey $key): GithubDeviceAttempt|null
    {
        $sealed = $this->cache->get($key->attemptKey());

        if (! is_string($sealed)) {
            return null;
        }

        return GithubDeviceAttempt::from($this->encrypter->decrypt($sealed));
    }

    public function finished(GithubDeviceAttemptKey $key): DeviceLoginStatus|null
    {
        $finished = $this->cache->get($key->finishedKey());

        if (! is_array($finished)) {
            return null;
        }

        return DeviceLoginStatus::from($finished);
    }

    public function save(GithubDeviceAttemptKey $key, GithubDeviceAttempt $attempt): void
    {
        $sealed = $this->encrypter->encrypt($attempt->toArray());

        $secondsLeft = $attempt->secondsLeft($this->clock->now()->getTimestamp());

        $this->cache->put($key->attemptKey(), $sealed, $secondsLeft);
    }

    /**
     * Ends the sign-in and keeps its result a short while, so a repeated call answers it without a second exchange.
     */
    public function finish(GithubDeviceAttemptKey $key, DeviceLoginStatus $result): void
    {
        $this->cache->forget($key->attemptKey());
        $this->cache->put($key->finishedKey(), $result->toArray(), self::FINISHED_SECONDS);
    }

    public function forget(GithubDeviceAttemptKey $key): void
    {
        $this->cache->forget($key->attemptKey());
        $this->cache->forget($key->finishedKey());
    }

    /**
     * Forgets the sign-in once no exchange holds it; an account it connected stays connected.
     */
    public function cancel(GithubDeviceAttemptKey $key): void
    {
        $this->locks->lock($key->lockKey(), self::LOCK_SECONDS)->block(
            self::LOCK_WAIT_SECONDS,
            fn () => $this->forget($key),
        );
    }

    /**
     * @throws GithubDeviceAttemptsFull
     */
    private function addUnderLock(string $scope, GithubDeviceAttempt $attempt): string
    {
        $running = $this->runningIds($scope);

        if (self::isFull($running)) {
            throw GithubDeviceAttemptsFull::over(self::ACTIVE_ATTEMPT_LIMIT);
        }

        $attemptId = Str::uuid()->toString();

        $this->save(new GithubDeviceAttemptKey($scope, $attemptId), $attempt);
        $this->cache->put(self::scopeKey($scope), [...$running, $attemptId], self::SCOPE_SECONDS);

        return $attemptId;
    }

    /**
     * The ids of the scope whose sign-in still runs; an expired or ended one drops out.
     *
     * @return list<string>
     */
    private function runningIds(string $scope): array
    {
        /**
         * @var list<string> $listed written by add()
         */
        $listed = $this->cache->get(self::scopeKey($scope), []);

        return array_values(array_filter($listed, fn (string $attemptId) => $this->isRunning($scope, $attemptId)));
    }

    private function isRunning(string $scope, string $attemptId): bool
    {
        return $this->cache->has(new GithubDeviceAttemptKey($scope, $attemptId)->attemptKey());
    }

    /**
     * @param  list<string>  $running
     */
    private static function isFull(array $running): bool
    {
        return count($running) >= self::ACTIVE_ATTEMPT_LIMIT;
    }

    private static function scopeKey(string $scope): string
    {
        return "github-device-attempts:{$scope}";
    }

    /**
     * @phpstan-assert-if-true LockProvider $store
     */
    private function isLockProvider(mixed $store): bool
    {
        return $store instanceof LockProvider;
    }
}
