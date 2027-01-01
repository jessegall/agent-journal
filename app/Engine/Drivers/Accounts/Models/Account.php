<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Models;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Data\RecordProviderBusyData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Accounts\Dto\DefaultAccountLabel;
use App\Engine\Drivers\Accounts\Events\AccountCreated;
use App\Engine\Drivers\Accounts\Events\AccountDeleted;
use App\Engine\Drivers\Accounts\Events\AccountProviderBusyChanged;
use App\Engine\Drivers\Accounts\Events\AccountRenewed;
use App\Engine\Drivers\Accounts\Events\AccountSignInRefused;
use App\Engine\Drivers\Accounts\Events\AccountUpdated;
use App\Engine\Drivers\Accounts\Events\AccountUsageLimitsRecorded;
use App\Engine\Drivers\Accounts\Events\AccountUsageRecorded;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Models\Concerns\Api\AccountRelationApi;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A provider login the journal holds, named by the folder it lies in: the engine's own root.
 *
 * @implements ApiRecordProvider<AccountResource>
 *
 * @property string $id
 * @property AccountProvider $provider
 * @property string $label
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $actor_id
 * @property ClearableOption<DeliveryMethod> $delivery_method
 * @property ClearableOption<string> $usage_week
 * @property int $used_tokens
 * @property ClearableOption<string> $subscription
 * @property DataCollection<int, UsageLimitData> $usage_limits
 * @property string $owner_actor_id
 * @property bool $is_for_everyone
 * @property list<string> $user_ids
 * @property ClearableOption<string> $provider_busy_at
 * @property ClearableOption<string> $sign_in_refused_at
 * @property-read Models\Actor $ownerActor
 *
 * @method static \App\Engine\Domains\ModelQuery<static> allowedFor(string ...$actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> allowedForAllUsers()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> held()
 * @method static \App\Engine\Domains\ModelQuery<static> heldFor(\App\Engine\Drivers\Accounts\Providers\AccountProvider $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> labelledLike(string $label)
 * @method static \App\Engine\Domains\ModelQuery<static> localOf(string $actorId, \App\Engine\Drivers\Accounts\Providers\AccountProvider $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $label)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> offeredTo(\App\Engine\Drivers\Accounts\Providers\AccountProvider $provider, list<string> $actorIds, \App\Engine\Options\Option<string> $currentId)
 * @method static \App\Engine\Domains\ModelQuery<static> openToUser(\App\Engine\Options\Option<string> $userId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> readyFor(string ...$actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> usableBy(string $actorId, \App\Engine\Drivers\Accounts\Providers\AccountProvider $provider)
 *
 * @mixin \Eloquent
 */
#[Table('accounts')]
final class Account extends RootModel implements ApiRecordProvider
{
    use AccountRelationApi;
    use BelongsToOneActor;

    protected $attributes = [
        'is_for_everyone' => false,
        'user_ids' => '[]',
        'used_tokens' => 0,
        'subscription' => Option::NONE,
        'usage_limits' => '[]',
        'provider_busy_at' => Option::NONE,
        'sign_in_refused_at' => Option::NONE,
    ];

    /**
     * How long a busy provider is believed without news.
     */
    private const int BUSY_MINUTES = 5;

    /**
     * {@inheritDoc}
     *
     * @column delivery_method \App\Engine\Options\ClearableOption<\App\Engine\Drivers\Enums\DeliveryMethod>
     * @column user_ids list<string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'provider' => AccountProvider::class,
            'actor_id' => ClearableOption::class,
            'delivery_method' => ClearableOption::asCast(DeliveryMethod::class),
            'usage_week' => ClearableOption::class,
            'used_tokens' => 'integer',
            'is_for_everyone' => 'boolean',
            'user_ids' => 'array',
            'subscription' => ClearableOption::class,
            'usage_limits' => DataCollection::asCast(UsageLimitData::class),
            'provider_busy_at' => ClearableOption::class,
            'sign_in_refused_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The actor's local account for the driver: the login on their own machine, which the journal does not hold.
     */
    public static function createLocal(string $id, Actor $actor, CreateLocalAccountData $data): self
    {
        $account = new self();

        $account->setActor($actor);
        $account->setOwnerActor($actor);

        $account->fillFromData($data);

        $account->id = $id;
        $account->label = __('core.engine.drivers.accounts.local_label', ['provider' => $data->provider->label()]);

        $account->save();

        $account->raise(new AccountCreated($account->id, $account->provider));

        return $account;
    }

    /**
     * The login a provider login left in its folder as an account, named as the provider says or after the provider;
     * refused when the folder holds no login.
     *
     * @param  AccountLogin  $login
     * @param  DefaultAccountLabel  $default
     * @param  Option<string>  $accountName
     * @return self
     */
    public static function createForLogin(
        AccountLogin $login,
        DefaultAccountLabel $default,
        Option $accountName = new None(),
    ): self {
        $account = new self();

        $account->id = $login->id;
        $account->provider = $login->provider;
        $account->owner_actor_id = $login->actor_id;
        $account->label = $accountName->getOrCall($default->label(...));

        $account->save();

        $account->raise(new AccountCreated($account->id, $account->provider));

        return $account;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the account the name it shows under, and a local account the way a waiting message reaches its owner's driver.
     */
    public function updateWith(UpdateAccountData $data): void
    {
        $this->fillFromData($data, $this->offeredValue(...));

        $this->save();

        $this->raise(new AccountUpdated($this->id, $this->provider));
    }

    /**
     * Lets everyone run agents on the account, or only its owner and the users chosen for it.
     */
    public function shareWithEveryone(bool $isForEveryone): void
    {
        $this->is_for_everyone = $isForEveryone;

        $this->save();

        $this->raise(new AccountUpdated($this->id, $this->provider));
    }

    /**
     * Lets the user run agents on the account, or no longer.
     */
    public function shareWith(string $userId, bool $isAllowed): void
    {
        $others = array_values(array_diff($this->user_ids, [$userId]));

        $this->user_ids = $isAllowed ? [...$others, $userId] : $others;

        $this->save();

        $this->raise(new AccountUpdated($this->id, $this->provider));
    }

    /**
     * Adds the tokens a turn used to this week's; a new week starts again from them, and those measured in an earlier
     * week are left out of this one.
     */
    public function recordUsage(RecordAccountUsageData $data, CarbonInterface $measuredAt): void
    {
        if (! self::isCurrentWeek(self::weekOf($measuredAt))) {
            return;
        }

        $this->fillFromData($data, $this->addedToCurrentWeek(...));

        $this->usage_week = self::weekOf(now());

        $this->save();

        $this->raise(new AccountUsageRecorded($this->id, $this->provider, $this->used_tokens));
    }

    /**
     * Stores the subscription and the newest report of each of its limits; a limit the report leaves out stays as it was.
     */
    public function recordUsageLimits(RecordUsageLimitsData $data): void
    {
        $this->fillFromData($data, $this->valueWithStoredLimits(...));

        $this->save();

        $this->raise(new AccountUsageLimitsRecorded($this->id, $this->provider));
    }

    /**
     * Keeps since when the provider keeps a turn on the account waiting, or lets that go once it answers.
     */
    public function recordProviderBusy(RecordProviderBusyData $data): void
    {
        if (! $data->isBusy && $this->provider_busy_at->isEmpty()) {
            return;
        }

        if ($data->isBusy) {
            $this->provider_busy_at = now();
        } else {
            $this->provider_busy_at->clear();
        }

        $this->save();

        $this->raise(new AccountProviderBusyChanged($this->id, $this->provider));
    }

    /**
     * Keeps since when the provider refuses the sign-in; nothing for a local account, whose login the journal does not
     * hold, or one marked already.
     */
    public function refuseSignIn(): void
    {
        if ($this->isLocal() || $this->sign_in_refused_at->isDefined()) {
            return;
        }

        $this->sign_in_refused_at = now();

        $this->save();

        $this->raise(new AccountSignInRefused($this->id, $this->provider));
    }

    /**
     * Removes the account; the agents that run on it are moved by the Agents domain.
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new AccountDeleted($this->id, $this->provider));

        return $deleted;
    }

    /**
     * Notes that the account's login was renewed by a new sign-in.
     */
    public function renewLogin(): void
    {
        $this->sign_in_refused_at->clear();

        $this->touch();

        $this->raise(new AccountRenewed($this->id, $this->provider));
    }

    // ----------[ Relations ]----------

    /**
     * The owner actor of the account.
     *
     * @return BelongsTo<Models\Actor, $this>
     */
    public function ownerActor(): BelongsTo
    {
        return $this->belongsTo(Models\Actor::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor may run agents on the account: it is for everyone, belongs to the actor, or was shared with
     * them.
     */
    public function isAllowedFor(string $actorId): bool
    {
        return $this->is_for_everyone
            || $this->owner_actor_id === $actorId
            || in_array($actorId, $this->user_ids, true);
    }

    /**
     * Whether the actor manages the account, and so may change and remove it.
     */
    public function isOwnedBy(Actor $actor): bool
    {
        return $this->owner_actor_id === $actor->actorId();
    }

    /**
     * Whether a driver reported the limits of the account's subscription after the moment.
     */
    public function hasUsageReportSince(CarbonInterface $moment): bool
    {
        return $this->usage_limits->toCollection()->contains(
            static fn (UsageLimitData $limit): bool => $limit->reportedAt->isAfter($moment),
        );
    }

    /**
     * Whether a driver reported that a limit of the subscription is used up, and its window did not start again since.
     */
    public function isUsedUp(): bool
    {
        return $this->usage_limits->toCollection()->contains(
            static fn (UsageLimitData $limit): bool => $limit->stillBlocks(),
        );
    }

    /**
     * Whether the report says a limit is used up or its window started again, which the account does not know yet.
     */
    public function learnsFrom(RecordUsageLimitsData $report): bool
    {
        $known = $this->usage_limits->toCollection()->keyBy(
            static fn (UsageLimitData $limit): string => $limit->slot(),
        );

        return array_any(
            $report->usageLimits,
            static fn (UsageLimitData $limit): bool => Option::fromValue($known->get($limit->slot()))
                ->filterNot($limit->isNewsTo(...))
                ->isEmpty(),
        );
    }

    /**
     * Whether the report names a use or a start of a limit other than the account shows.
     */
    public function showsOtherThan(RecordUsageLimitsData $report): bool
    {
        $known = $this->usage_limits->toCollection()->keyBy(
            static fn (UsageLimitData $limit): string => $limit->slot(),
        );

        return array_any(
            $report->usageLimits,
            static fn (UsageLimitData $limit): bool => Option::fromValue($known->get($limit->slot()))
                ->filter($limit->matches(...))
                ->isEmpty(),
        );
    }

    /**
     * Whether the account is a local one: the login on its owner's own machine, which the journal does not hold.
     */
    public function isLocal(): bool
    {
        return $this->actor_id->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The keys of the drivers its provider runs on.
     *
     * @return list<string>
     */
    public function driverKeys(): array
    {
        return array_map(static fn (string $driver): string => $driver::key(), $this->provider->drivers());
    }

    /**
     * Whose agents alone may use it, by their ids; none for one for everyone.
     *
     * @return Option<list<string>>
     */
    public function limitedToOwnerIds(): Option
    {
        if ($this->is_for_everyone) {
            return new None();
        }

        return new Some([$this->owner_actor_id, ...$this->user_ids]);
    }

    /**
     * Until when the provider is taken to be busy; none when it answered last or that was too long ago.
     *
     * @return Option<CarbonImmutable>
     */
    public function providerBusyUntil(): Option
    {
        return $this->provider_busy_at
            ->map(static fn (string $since): CarbonImmutable => CarbonImmutable::parse($since)
                ->addMinutes(self::BUSY_MINUTES))
            ->filter(static fn (CarbonImmutable $until): bool => $until->isFuture());
    }

    /**
     * The tokens the account's turns used this week; none in a week without a turn.
     */
    public function currentWeekTokens(): int
    {
        $isPastWeek = $this->usage_week->filter(self::isCurrentWeek(...))->isEmpty();

        if ($isPastWeek) {
            return 0;
        }

        return $this->used_tokens;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AccountResource
    {
        return AccountResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refused when the account's login is not of the driver's provider.
     */
    public function assertProvider(AccountProvider $provider): void
    {
        if ($this->isDifferentProvider($provider)) {
            throw AccountRefused::providerMismatch($this->id, $provider->key());
        }
    }

    /**
     * Refused when the provider's terminal driver does not offer the way to reach its driver.
     */
    private function assertDeliveryMethodOffered(DeliveryMethod $deliveryMethod): void
    {
        $isOffered = in_array($deliveryMethod, $this->provider->deliveryMethods(), true);

        if (! $isOffered) {
            throw AccountRefused::deliveryMethodNotOffered($this->id);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The tokens given, added to those already used this week.
     */
    private function addedToCurrentWeek(int $tokens): int
    {
        return $tokens + $this->currentWeekTokens();
    }

    /**
     * The value as given; the limits together with those reported earlier.
     */
    private function valueWithStoredLimits(mixed $value, string $property): mixed
    {
        if ($property === 'usageLimits') {
            return UsageLimitData::newestOf(...$this->usage_limits->all(), ...$value);
        }

        return $value;
    }

    /**
     * Whether the account's usage is of the current week.
     */
    private static function isCurrentWeek(string $week): bool
    {
        return $week === self::weekOf(now());
    }

    /**
     * The date of the first day of the week the moment is in.
     */
    private static function weekOf(CarbonInterface $moment): string
    {
        return CarbonImmutable::instance($moment)->setTimezone(now()->getTimezone())->startOfWeek()->toDateString();
    }

    /**
     * The value as given; refused for a way to reach the driver that the provider's terminal driver does not offer.
     */
    private function offeredValue(mixed $value, string $property): mixed
    {
        if ($property === 'deliveryMethod') {
            $this->assertDeliveryMethodOffered($value);
        }

        return $value;
    }

    /**
     * Whether the account belongs to another provider.
     */
    private function isDifferentProvider(AccountProvider $provider): bool
    {
        return $this->provider->doesNotEqual($provider);
    }

    /**
     * Limits the accounts to the actor's own, and those the journal holds that the actor may use.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    private static function limitToActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId)
            ->orWhere(static fn (Builder $held) => $held->readyFor($actorId));
    }

    /**
     * Limits the accounts to those for everyone, and those that every one of the actors may use.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>  $actorIds
     */
    private static function limitToShared(Builder $query, array $actorIds): void
    {
        $query->where('is_for_everyone', true);

        if ($actorIds !== []) {
            $query->orWhere(self::limitToEveryActor(?, $actorIds));
        }
    }

    /**
     * Limits the accounts to those each of the actors may use, as its owner or because it was given to them.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>  $actorIds
     */
    private static function limitToEveryActor(Builder $query, array $actorIds): void
    {
        foreach ($actorIds as $actorId) {
            $query->where(static fn (Builder $one) => $one
                ->where('owner_actor_id', $actorId)
                ->orWhereJsonContains('user_ids', $actorId));
        }
    }

    /**
     * Limits the accounts to those the actors may use, and the current one.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     * @param  Option<string>  $currentId
     */
    private static function limitToOffered(Builder $query, array $actorIds, Option $currentId = new None()): void
    {
        $query->allowedFor(...$actorIds);

        foreach ($currentId as $accountId) {
            $query->orWhere('id', $accountId);
        }
    }

    // ----------[ Scopes ]----------

    /**
     * The accounts whose name is the name given, alone or followed by a number.
     *
     * @param  Builder<self>  $query
     * @param  string  $label
     */
    #[Scope]
    protected function labelledLike(Builder $query, string $label): void
    {
        $query->where('label', $label)->orWhere('label', 'like', $label.' %');
    }

    /**
     * Limits the accounts to the one called by exactly the name.
     *
     * @param  Builder<self>  $query
     * @param  string  $label
     */
    #[Scope]
    protected function named(Builder $query, string $label): void
    {
        $query->where('label', $label);
    }

    /**
     * Limits the accounts to the actor's local account for the driver.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     */
    #[Scope]
    protected function localOf(Builder $query, string $actorId, AccountProvider $provider): void
    {
        $query->where('actor_id', $actorId)->where('provider', $provider->key());
    }

    /**
     * Limits the accounts to those the actor may run the driver on: their own account of the driver, and the ones the
     * journal holds for it.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     */
    #[Scope]
    protected function usableBy(Builder $query, string $actorId, AccountProvider $provider): void
    {
        $query->where('provider', $provider->key())->where(self::limitToActor(?, $actorId));
    }

    /**
     * Limits the accounts to those every one of the actors may run agents on; only those for everyone when there are none.
     *
     * @param  Builder<self>  $query
     * @param  string  ...$actorIds
     */
    #[Scope]
    protected function allowedFor(Builder $query, string ...$actorIds): void
    {
        $query->where(self::limitToShared(?, $actorIds));
    }

    /**
     * Limits the accounts to those every user of the journal may run agents on, for work the journal does by itself.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function allowedForAllUsers(Builder $query): void
    {
        $query->allowedFor(...User::query()->pluck('id')->all());
    }

    /**
     * Limits the accounts to the logins the journal holds, not the local ones of a user's machine.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function held(Builder $query): void
    {
        $query->whereNull('actor_id');
    }

    /**
     * Limits the accounts to the logins the journal holds that every one of the actors may run agents on.
     *
     * @param  Builder<self>  $query
     * @param  string  ...$actorIds
     */
    #[Scope]
    protected function readyFor(Builder $query, string ...$actorIds): void
    {
        $query->held()->allowedFor(...$actorIds);
    }

    /**
     * Limits the accounts to the logins the journal holds that the user may use; without a user, those every user may
     * use.
     *
     * @param  Builder<self>  $query
     * @param  Option<string>  $userId
     */
    #[Scope]
    protected function openToUser(Builder $query, Option $userId = new None()): void
    {
        foreach ($userId as $id) {
            $query->readyFor($id);

            return;
        }

        $query->held()->allowedForAllUsers();
    }

    /**
     * Limits the accounts to the provider's logins the journal holds, not the local ones of a user's machine.
     *
     * @param  Builder<self>  $query
     * @param  AccountProvider  $provider
     */
    #[Scope]
    protected function heldFor(Builder $query, AccountProvider $provider): void
    {
        $query->held()->where('provider', $provider->key());
    }

    /**
     * Limits the accounts to those an agent of the actors may run on: the provider's the journal holds that all of them
     * may use, beside the one the agent has already. The newest comes first, which a new agent starts on.
     *
     * @param  Builder<self>  $query
     * @param  AccountProvider  $provider
     * @param  list<string>  $actorIds
     * @param  Option<string>  $currentId
     */
    #[Scope]
    protected function offeredTo(
        Builder $query,
        AccountProvider $provider,
        array $actorIds,
        Option $currentId = new None(),
    ): void {
        $query->heldFor($provider)
            ->where(self::limitToOffered(?, $actorIds, $currentId))
            ->newestFirst();
    }

    /**
     * Orders the accounts newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
