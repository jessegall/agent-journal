<?php

declare(strict_types=1);

namespace App\Accounts\Models;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Enums\SignInType;
use App\Accounts\Events\SignInAttemptChanged;
use App\Accounts\Exceptions\SignInRefused;
use App\Accounts\Resources\SignInAttemptResource;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\Contracts\EventSource;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * One sign-in of a driver by a method, for a new account or again for a saved one: a login run in a container shows
 * its challenge until it ends, a pasted login waits for its secret.
 *
 * @property string $id
 * @property string $driver
 * @property SignInMethod $method
 * @property string|null $account_id
 * @property string|null $result_account_id
 * @property SignInStatus $status
 * @property string|null $address
 * @property string|null $code
 * @property string|null $container_id
 * @property string|null $refusal
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $cleaned_at
 * @property CarbonImmutable|null $credentials_pruned_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read SignInType $type
 *
 * @mixin \Eloquent
 */
final class SignInAttempt extends JournalModel implements EventSource, ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * How long a sign-in may wait for the user before it expires.
     */
    public const int MINUTE_LIMIT = 15;

    protected function casts(): array
    {
        return [
            'method' => SignInMethod::class,
            'status' => SignInStatus::class,
            'expires_at' => 'immutable_datetime',
            'cleaned_at' => 'immutable_datetime',
            'credentials_pruned_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A sign-in of the driver by the method, for the saved account or a new one; a pasted login waits for its secret at
     * once, a login run in a container starts first.
     */
    public static function create(string $driver, SignInMethod $method, string|null $accountId): self
    {
        $attempt = new self();
        $attempt->prepare($driver, $method, $accountId);
        $attempt->saveAndAssert();
        $attempt->raise(new SignInAttemptChanged($attempt->id, $attempt->driver, $attempt->status));

        return $attempt;
    }

    // ----------[ Mutations ]----------

    /**
     * The driver's login runs in its container now.
     */
    public function runIn(string $containerId): void
    {
        $this->container_id = $containerId;
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    /**
     * The login running in its container shows what the user approves: an address and, for some drivers, a code.
     */
    public function showChallenge(string $address, string|null $code): void
    {
        $this->address = $address;
        $this->code = $code;
        $this->status = SignInStatus::Waiting;
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    /**
     * The secret or code arrived and the login is being checked; a sign-in that waits for no answer refuses it.
     *
     * @throws SignInRefused
     */
    public function takeReply(): void
    {
        $this->assertWaiting();
        $this->status = SignInStatus::Checking;
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    /**
     * The login holds: the account it signed in is the result.
     */
    public function complete(string $accountId): void
    {
        $this->result_account_id = $accountId;
        $this->status = SignInStatus::Complete;
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    /**
     * The sign-in ended without a login, as the status says and for the reason given.
     */
    public function end(SignInStatus $status, string $refusal): void
    {
        $this->status = $status;
        $this->refusal = $refusal;
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    /**
     * Records that the attempt's container and temporary files are gone.
     */
    public function recordCleanup(): void
    {
        $this->cleaned_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    /**
     * Records that the unused credential generation is gone.
     */
    public function recordCredentialsPruned(): void
    {
        $this->credentials_pruned_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    // ----------[ Predicates ]----------

    public function isLive(): bool
    {
        return $this->status->isLive();
    }

    public function hasExpired(CarbonImmutable $now): bool
    {
        return $this->expires_at->lessThanOrEqualTo($now);
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SignInAttemptResource
    {
        return SignInAttemptResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<SignInType, never>
     */
    protected function type(): Attribute
    {
        return Accessor::get(fn () => SignInType::forAccount($this->account_id));
    }

    // ----------[ Asserts ]----------

    /**
     * @throws SignInRefused
     */
    public function assertWaiting(): void
    {
        if ($this->status !== SignInStatus::Waiting) {
            throw SignInRefused::notWaiting($this->id);
        }
    }

    // ----------[ Internals ]----------

    private function prepare(string $driver, SignInMethod $method, string|null $accountId): void
    {
        $this->driver = $driver;
        $this->method = $method;
        $this->account_id = $accountId;
        $this->status = $method->isSecret() ? SignInStatus::Waiting : SignInStatus::Starting;
        $this->expires_at = CarbonImmutable::now()->addMinutes(self::MINUTE_LIMIT);
    }

    // ----------[ Queries ]----------

    public static function findById(string $attemptId): self
    {
        return self::query()->whereKey($attemptId)->firstOrFail();
    }

    /**
     * The sign-ins the Accounts page shows: the live ones and those that ended in the last minutes, newest first.
     *
     * @return list<self>
     */
    public static function findShown(): array
    {
        return array_values(self::query()->shown(CarbonImmutable::now())->newestFirst()->limit(50)->get()->all());
    }

    /**
     * The sign-in of the driver by the method, for the account or a new one, that still runs; none when there is none.
     */
    public static function findLiveFor(string $driver, SignInMethod $method, string|null $accountId): self|null
    {
        return self::query()->live()->ofSignIn($driver, $method, $accountId)->newestFirst()->first();
    }

    public static function findLocked(string $attemptId): self
    {
        return self::query()->whereKey($attemptId)->lockForUpdate()->firstOrFail();
    }

    public static function findLiveOfAccount(string $accountId): self|null
    {
        return self::query()->live()->ofAccount($accountId)->newestFirst()->first();
    }

    /**
     * @return list<string>
     */
    public static function resolveWatchIds(): array
    {
        $before = CarbonImmutable::now()->subMinute();
        $attempts = self::query()->live()->lastSeenBefore($before)->limit(100)->pluck('id');

        return array_values($attempts->all());
    }

    /**
     * @return list<string>
     */
    public static function resolveCleanupIds(): array
    {
        $attempts = self::query()->needsCleanup()->oldestFirst()->limit(100)->pluck('id');

        return array_values($attempts->all());
    }

    /**
     * @return list<string>
     */
    public static function resolveOrphanedGenerationIds(): array
    {
        $attempts = self::query()->orphanedGeneration()->oldestFirst()->limit(100)->pluck('id');

        return array_values($attempts->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAccount(Builder $query, string $accountId): void
    {
        $query->where('account_id', $accountId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastSeenBefore(Builder $query, CarbonImmutable $before): void
    {
        $query->where('updated_at', '<', $before)->orderBy('updated_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function needsCleanup(Builder $query): void
    {
        $query->whereNotIn('status', SignInStatus::live())->whereNull('cleaned_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orphanedGeneration(Builder $query): void
    {
        $query->whereNotNull('result_account_id')
            ->whereNull('credentials_pruned_at')
            ->whereNotExists(fn ($accounts) => $accounts->select('id')->from('accounts')
                ->whereColumn('accounts.id', 'sign_in_attempts.result_account_id'));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->whereIn('status', SignInStatus::live());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSignIn(Builder $query, string $driver, SignInMethod $method, string|null $accountId): void
    {
        $query->where('driver', $driver)->where('method', $method)->where('account_id', $accountId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function shown(Builder $query, CarbonImmutable $now): void
    {
        $query->where('expires_at', '>', $now->subMinutes(self::MINUTE_LIMIT));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('created_at')->orderByDesc('id');
    }
}
