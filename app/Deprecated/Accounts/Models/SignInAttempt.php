<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Models;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Enums\SignInStatus;
use App\Deprecated\Accounts\Enums\SignInType;
use App\Deprecated\Accounts\Events\SignInAttemptChanged;
use App\Deprecated\Accounts\Exceptions\SignInRefused;
use App\Deprecated\Accounts\Resources\SignInAttemptResource;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Casts\StringValueCast;
use App\Deprecated\Models\Support\Contracts\EventSource;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Deprecated\Accounts\Models\Account;

/**
 * One sign-in of a driver by a method, for a new account or again for a saved one: a login run in a container shows
 * its challenge until it ends, a pasted login waits for its secret.
 *
 * @property string $id
 * @property DriverKey $driver
 * @property SignInMethod $method
 * @property string|null $account_id
 * @property string|null $result_account_id
 * @property SignInStatus $status
 * @property string|null $address
 * @property string|null $code
 * @property string|null $container_id
 * @property string|null $refusal
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $cleaned_at
 * @property CarbonImmutable|null $credentials_pruned_at
 * @property-read RecordMetadata $record_metadata
 * @property-read SignInType $type
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SignInAttempt extends JournalModel implements EventSource, RootModel
{
    use Linkable;

    /**
     * How long a sign-in may wait for the user before it expires.
     */
    public const int MINUTE_LIMIT = 15;

    /**
     * The most sign-ins the add-account form shows.
     */
    public const int SHOWN_LIMIT = 50;

    protected function casts(): array
    {
        return [
            'driver' => StringValueCast::class.':'.DriverKey::class,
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
    public static function create(DriverKey $driver, SignInMethod $method, string|null $accountId = null): self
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
    public function showChallenge(string $address, string|null $code = null): void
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

    /**
     * Whether the attempt signs in the same place: the account when one is named, else a new account by the method.
     */
    public function isSameSignIn(SignInMethod $method, string|null $accountId = null): bool
    {
        if ($accountId !== null) {
            return $this->account_id === $accountId;
        }

        return $this->account_id === null && $this->method === $method;
    }

    public function isLive(): bool
    {
        return $this->status->isLive();
    }

    public function hasExpired(CarbonImmutable $now): bool
    {
        return $this->expires_at->lessThanOrEqualTo($now);
    }

    // ----------[ Getters ]----------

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

    private function prepare(DriverKey $driver, SignInMethod $method, string|null $accountId = null): void
    {
        $this->driver = $driver;
        $this->method = $method;
        $this->account_id = $accountId;
        $this->status = $method->isSecret() ? SignInStatus::Waiting : SignInStatus::Starting;
        $this->expires_at = CarbonImmutable::now()->addMinutes(self::MINUTE_LIMIT);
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
        $resultAccount = Account::query()->resultOfOuterAttempt();
        $query->whereNotNull('result_account_id')->whereNull('credentials_pruned_at')->whereNotExists($resultAccount);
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
    #[Scope, ResolverNarrowing]
    protected function unwatched(Builder $query, int $limit): void
    {
        $before = CarbonImmutable::now()->subMinute();

        $query->live()->lastSeenBefore($before)->limit($limit);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function liveOfDriver(Builder $query, DriverKey $driver): void
    {
        $query->live()->where('driver', $driver->key)->newestFirst();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSignIn(Builder $query, DriverKey $driver, SignInMethod $method, string|null $accountId = null): void
    {
        $query->where('driver', $driver->key)->where('method', $method)->where('account_id', $accountId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function shownNow(Builder $query): void
    {
        $query->shown(CarbonImmutable::now())->newestFirst()->limit(self::SHOWN_LIMIT);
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
