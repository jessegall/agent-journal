<?php

declare(strict_types=1);

namespace App\Accounts\Models;

use App\Accounts\Enums\SignInMethod;
use App\Accounts\Enums\SignInStatus;
use App\Accounts\Enums\SignInType;
use App\Accounts\Events\SignInAttemptChanged;
use App\Accounts\Exceptions\SignInRefused;
use App\Accounts\Resources\SignInAttemptResource;
use App\Accounts\Routines\Data\SignInProgress;
use App\Bus\Routines\Models\RoutineRun;
use App\Drivers\DriverKey;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Casts\StringValueCast;
use App\Models\Support\Contracts\EventSource;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
 * @property string|null $uid_probe_run_id
 * @property int|null $volume_uid
 * @property string|null $container_run_id
 * @property string|null $observation_digest
 * @property-read RoutineRun|null $containerRun
 * @property-read SignInProgress $progress
 * @property-read RecordMetadata $record_metadata
 * @property-read SignInType $type
 * @property-read RoutineRun|null $uidProbeRun
 *
 * @mixin \Eloquent
 */
final class SignInAttempt extends JournalModel implements EventSource, RootModel
{
    use Linkable;

    /**
     * How long a sign-in may wait for the user before it expires.
     */
    public const int MINUTE_LIMIT = 15;

    protected function casts(): array
    {
        return [
            'driver' => StringValueCast::class.':'.DriverKey::class,
            'method' => SignInMethod::class,
            'status' => SignInStatus::class,
            'volume_uid' => 'integer',
            'expires_at' => 'immutable_datetime',
            'cleaned_at' => 'immutable_datetime',
            'credentials_pruned_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Opens a sign-in of the driver by the method, for the saved account or a new one.
     */
    public static function create(
        DriverKey $driver,
        SignInMethod $method,
        string|null $accountId,
        SignInStatus $initial,
    ): self {
        $attempt = new self();
        $attempt->prepare($driver, $method, $accountId, $initial);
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
     * Records a permanent failure of the attempt's container.
     */
    public function failContainer(): void
    {
        $this->end(SignInStatus::Failed, 'The sign-in container could not finish.');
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

    /**
     * Records the probe this sign-in waits for before accepting a secret.
     */
    public function awaitVolumeOwner(string $runId): void
    {
        $this->uid_probe_run_id = $runId;
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    /**
     * Opens a live pasted sign-in for input with the verified accounts-volume owner.
     */
    public function acceptVolumeOwner(int $ownerId): void
    {
        if ($this->hasClosedChallengeWindow()) {
            return;
        }

        $this->volume_uid = $ownerId;

        if ($this->method->isSecret()) {
            $this->status = SignInStatus::Waiting;
        }

        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    /**
     * Records the durable routine that owns this attempt's authentication container.
     */
    public function followContainerRoutine(string $runId): void
    {
        $this->container_run_id = $runId;
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    /**
     * Remembers the last published observation so the watcher only wakes on changes.
     */
    public function observeContainer(string $digest): void
    {
        $this->observation_digest = $digest;
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    /**
     * Records that the provider exited before displaying a challenge and its login can be checked.
     */
    public function readyToCheck(): void
    {
        $this->status = SignInStatus::Checking;
        $this->saveAndAssert();
        $this->raise(new SignInAttemptChanged($this->id, $this->driver, $this->status));
    }

    // ----------[ Predicates ]----------

    public function isLive(): bool
    {
        return $this->status->isLive();
    }

    public function isPreparingVolume(): bool
    {
        return $this->status === SignInStatus::Starting && $this->uid_probe_run_id !== null
            && $this->volume_uid === null;
    }

    public function isPreparingSecret(): bool
    {
        return $this->method->isSecret() && $this->status === SignInStatus::Starting;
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

    /**
     * Where the sign-in stands, as its container routine reports it.
     *
     * @return Attribute<SignInProgress, never>
     */
    protected function progress(): Attribute
    {
        return Accessor::get(fn () => SignInProgress::from([
            'status' => $this->status,
            'digest' => $this->observation_digest,
            'accountId' => $this->result_account_id,
        ]));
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

    private function prepare(
        DriverKey $driver,
        SignInMethod $method,
        string|null $accountId,
        SignInStatus $initial,
    ): void {
        $this->driver = $driver;
        $this->method = $method;
        $this->account_id = $accountId;
        $this->status = $initial;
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
    #[Scope]
    protected function ofSignIn(Builder $query, DriverKey $driver, SignInMethod $method, string|null $accountId = null): void
    {
        $query->where('driver', $driver->key)->where('method', $method)->where('account_id', $accountId);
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

    /**
     * The container run the record belongs to.
     *
     * @return BelongsTo<RoutineRun, $this>
     */
    public function containerRun(): BelongsTo
    {
        return $this->belongsTo(RoutineRun::class, 'container_run_id');
    }

    /**
     * The uid probe run the record belongs to.
     *
     * @return BelongsTo<RoutineRun, $this>
     */
    public function uidProbeRun(): BelongsTo
    {
        return $this->belongsTo(RoutineRun::class, 'uid_probe_run_id');
    }

    private function hasClosedChallengeWindow(): bool
    {
        return $this->status !== SignInStatus::Starting || $this->hasExpired(CarbonImmutable::now());
    }
}
