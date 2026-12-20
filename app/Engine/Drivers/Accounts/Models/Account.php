<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\DataCollection;
use App\Engine\Domains\RootModel;
use App\Engine\Drivers\Accounts\Data\CreateAccountData;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Data\RecordAccountUsageData;
use App\Engine\Drivers\Accounts\Data\RecordUsageLimitsData;
use App\Engine\Drivers\Accounts\Data\UpdateAccountData;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Accounts\Dto\DefaultAccountLabel;
use App\Engine\Drivers\Accounts\Dto\LoginFilePresence;
use App\Engine\Drivers\Accounts\Events\AccountCreated;
use App\Engine\Drivers\Accounts\Events\AccountDeleted;
use App\Engine\Drivers\Accounts\Events\AccountRenewed;
use App\Engine\Drivers\Accounts\Events\AccountUpdated;
use App\Engine\Drivers\Accounts\Events\AccountUsageLimitsRecorded;
use App\Engine\Drivers\Accounts\Events\AccountUsageRecorded;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A provider login the journal holds, named by the folder it lies in: the engine's own root.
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
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> held()
 * @method static \App\Engine\Domains\ModelQuery<static> heldFor(\App\Engine\Drivers\Accounts\Providers\AccountProvider $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> labelledLike(string $label)
 * @method static \App\Engine\Domains\ModelQuery<static> localOf(string $actorId, \App\Engine\Drivers\Accounts\Providers\AccountProvider $provider)
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $label)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> usableBy(string $actorId, \App\Engine\Drivers\Accounts\Providers\AccountProvider $provider)
 *
 * @mixin \Eloquent
 */
#[Table('accounts')]
final class Account extends RootModel
{
    use BelongsToOneActor;

    protected $attributes = [
        'used_tokens' => 0,
        'subscription' => Option::NONE,
        'usage_limits' => '[]',
    ];

    /**
     * {@inheritDoc}
     *
     * @column delivery_method \App\Engine\Options\ClearableOption<\App\Engine\Drivers\Enums\DeliveryMethod>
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
            'subscription' => ClearableOption::class,
            'usage_limits' => DataCollection::asCast(UsageLimitData::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The login in this folder as an account, named after its provider when no label is given; refused when the folder
     * holds no login of its provider.
     */
    public static function create(
        string $id,
        LoginFilePresence $login,
        DefaultAccountLabel $default,
        CreateAccountData $data,
    ): self {
        self::assertLoginHeld($id, $data->provider, $login);

        $account = new self();

        $account->fillFromData($data);

        $account->id = $id;

        if (! $account->hasAttribute('label')) {
            $account->label = $default->label();
        }

        $account->save();

        $account->raise(new AccountCreated($account->id, $account->provider));

        return $account;
    }

    /**
     * The actor's local account for the program: the login on their own machine, which the journal does not hold.
     */
    public static function createLocal(string $id, Actor $actor, CreateLocalAccountData $data): self
    {
        $account = new self();

        $account->setActor($actor);

        $account->fillFromData($data);

        $account->id = $id;

        $account->label = __('core.engine.drivers.accounts.local_label_prefix').$data->provider->label();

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
        $account->label = $accountName->getOrCall($default->label(...));

        $account->save();

        $account->raise(new AccountCreated($account->id, $account->provider));

        return $account;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the account the name it shows under, and a local account the way a waiting message reaches its owner's program.
     */
    public function updateWith(UpdateAccountData $data): void
    {
        $this->fillFromData($data, $this->offeredValue(...));

        $this->save();

        $this->raise(new AccountUpdated($this->id, $this->provider));
    }

    /**
     * Adds the tokens a turn used to this week's; a new week starts again from them.
     */
    public function recordUsage(RecordAccountUsageData $data): void
    {
        $this->fillFromData($data, $this->addedToCurrentWeek(...));

        $this->usage_week = self::currentWeek();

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
        $this->touch();

        $this->raise(new AccountRenewed($this->id, $this->provider));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the account is a local one: the login on its owner's own machine, which the journal does not hold.
     */
    public function isLocal(): bool
    {
        return $this->actor_id->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The lowest effort the account's program offers.
     */
    public function lowestEffort(): DriverEffort
    {
        return $this->provider->lowestEffort();
    }

    /**
     * The model of the account's program for everyday work.
     */
    public function everydayModel(): DriverModel
    {
        return $this->provider->everydayModel();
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
     * Refused when the account's login is not of the program's provider.
     */
    public function assertProvider(AccountProvider $provider): void
    {
        if ($this->isDifferentProvider($provider)) {
            throw AccountRefused::providerMismatch($this->id, $provider->key());
        }
    }

    /**
     * Refused when the provider's terminal driver does not offer the way to reach its program.
     */
    private function assertDeliveryMethodOffered(DeliveryMethod $deliveryMethod): void
    {
        $isOffered = in_array($deliveryMethod, $this->provider->deliveryMethods(), true);

        if (! $isOffered) {
            throw AccountRefused::deliveryMethodNotOffered($this->id);
        }
    }

    /**
     * Refuses an account whose folder holds no login of its provider.
     */
    private static function assertLoginHeld(string $id, AccountProvider $provider, LoginFilePresence $login): void
    {
        if (! $login->isHeld) {
            throw AccountRefused::loginMissing($id, $provider->key());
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
        return $week === self::currentWeek();
    }

    /**
     * The date of the first day of the current week.
     */
    private static function currentWeek(): string
    {
        return CarbonImmutable::now()->startOfWeek()->toDateString();
    }

    /**
     * The value as given; refused for a way to reach the program that the provider's terminal driver does not offer.
     */
    private function offeredValue(mixed $value, string $property): mixed
    {
        $isDeliveryMethod = $property === 'deliveryMethod';

        if ($isDeliveryMethod) {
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
     * Limits the accounts to the actor's local account for the program.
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
     * Limits the accounts to those the actor may run the program on: their own account of the program, and the ones the
     * journal holds for it.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @param  AccountProvider  $provider
     */
    #[Scope]
    protected function usableBy(Builder $query, string $actorId, AccountProvider $provider): void
    {
        $query->where('provider', $provider->key())->where(static function (Builder $owner) use ($actorId): void {
            $owner->where('actor_id', $actorId)->orWhereNull('actor_id');
        });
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
