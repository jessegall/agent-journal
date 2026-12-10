<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Models;

use App\Deprecated\Accounts\AccountLoginService;
use App\Deprecated\Accounts\Eloquent\AccountOwnerScope;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Accounts\Events\AccountAdded;
use App\Deprecated\Accounts\Events\AccountRemoved;
use App\Deprecated\Accounts\Events\AccountRenamed;
use App\Deprecated\Accounts\Events\AccountSignedIn;
use App\Deprecated\Accounts\Events\AccountStartDefaultsChanged;
use App\Deprecated\Accounts\Models\Concerns\Api\AccountRelationApi;
use App\Deprecated\Accounts\Resources\AccountResource;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Casts\StringValueCast;
use App\Deprecated\Models\Support\Contracts\EventSource;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Models\SessionSwitch;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An account of one driver that agents run on: its login is a file in the account's folder on the accounts volume,
 * mounted read-only into its agents' containers.
 *
 * @property string $id
 * @property DriverKey $driver
 * @property string $label
 * @property int $name_revision
 * @property SignInMethod $sign_in_method
 * @property string|null $start_model
 * @property string|null $start_effort
 * @property bool $is_start_default
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $credential_generation
 * @property-read string $login_folder
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, SessionSwitch> $sessionSwitches
 * @property-read int|null $session_switches_count
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class Account extends JournalModel implements EventSource, RootModel
{
    use AccountRelationApi;
    use Linkable;

    protected $attributes = [
        'name_revision' => 1,
        'is_start_default' => false,
    ];

    protected function casts(): array
    {
        return [
            'driver' => StringValueCast::class.':'.DriverKey::class,
            'sign_in_method' => SignInMethod::class,
            'is_start_default' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new account of the driver, signed in by the method, under the label it is first given.
     */
    public static function create(DriverKey $driver, string $label, SignInMethod $method): self
    {
        $account = new self();
        $account->driver = $driver;
        $account->label = $label;
        $account->sign_in_method = $method;
        $account->saveAndAssert();
        $account->raise(new AccountAdded($account->id, $driver));

        return $account;
    }

    // ----------[ Mutations ]----------

    /**
     * The owner gives the account another label.
     */
    public function rename(string $label): void
    {
        $this->label = $label;
        $this->name_revision++;
        $this->saveAndAssert();
        $this->raise(new AccountRenamed($this->id, $this->driver));
    }

    /**
     * The account was signed in again by the method; its login file was written anew.
     */
    public function signInAgain(SignInMethod $method): void
    {
        $this->sign_in_method = $method;
        $this->saveAndAssert();
        $this->raise(new AccountSignedIn($this->id, $this->driver));
    }

    /**
     * Selects the completed attempt's login for future runs.
     */
    public function publishLogin(SignInMethod $method, string $attemptId): void
    {
        $this->credential_generation = $attemptId;
        $this->signInAgain($method);
    }

    /**
     * The model and effort agents of this account start with, and whether it is its driver's default account.
     */
    public function setStartDefaults(string|null $model, string|null $effort, bool $isDefault): void
    {
        $this->start_model = $model;
        $this->start_effort = $effort;
        $this->is_start_default = $isDefault;
        $this->saveAndAssert();
        $this->raise(new AccountStartDefaultsChanged($this->id, $this->driver));
    }

    /**
     * The owner removes the account; its login file goes with it.
     */
    public function remove(): void
    {
        $this->delete();
        $this->raise(new AccountRemoved($this->id, $this->driver));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AccountResource
    {
        return AccountResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<string, never>
     */
    protected function loginFolder(): Attribute
    {
        return Accessor::get($this->credentialFolder(...));
    }

    // ----------[ Internals ]----------

    private function credentialFolder(): string
    {
        if ($this->credential_generation === null) {
            return $this->id;
        }

        return AccountLoginService::generationFolder($this->credential_generation);
    }

    // ----------[ Scopes ]----------

    /**
     * The accounts in the order of their labels.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function byLabel(Builder $query): void
    {
        $query->orderBy('label');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofDriver(Builder $query, DriverKey $driver): void
    {
        $query->where('driver', $driver->key);
    }

    /**
     * The accounts of the driver with this key, whoever owns them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofDriverAcrossOwners(Builder $query, string $driver): void
    {
        $query->withoutGlobalScope(AccountOwnerScope::class)->where('driver', $driver);
    }

    /**
     * The accounts of the driver that the account with this id signs in to.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofDriverOfAccount(Builder $query, string $accountId): void
    {
        $query->whereIn('driver', $query->newModelInstance()->newQuery()->whereKey($accountId)->select('driver'));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function signedInBy(Builder $query, SignInMethod $method): void
    {
        $query->where('sign_in_method', $method->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function labelled(Builder $query, string $label): void
    {
        $query->where('label', $label);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function startDefault(Builder $query): void
    {
        $query->where('is_start_default', true);
    }

    /**
     * The account the outer sign-in attempt made.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function resultOfOuterAttempt(Builder $query): void
    {
        $query->select('id')->whereColumn('accounts.id', 'sign_in_attempts.result_account_id');
    }

    /**
     * The session switches of the record.
     *
     * @return HasMany<SessionSwitch, $this>
     */
    public function sessionSwitches(): HasMany
    {
        return $this->hasMany(SessionSwitch::class, 'account_id');
    }
}
