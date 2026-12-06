<?php

declare(strict_types=1);

namespace App\Accounts\Models;

use App\Accounts\AccountLoginService;
use App\Accounts\Eloquent\AccountOwnerScope;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Events\AccountAdded;
use App\Accounts\Events\AccountRemoved;
use App\Accounts\Events\AccountRenamed;
use App\Accounts\Events\AccountSignedIn;
use App\Accounts\Events\AccountStartDefaultsChanged;
use App\Accounts\Resources\AccountResource;
use App\Drivers\Contracts\TerminalDriver;
use App\Drivers\DriverKey;
use App\Mcp\Concerns\Linkable;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\Casts\StringValueCast;
use App\Support\Eloquent\Contracts\EventSource;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * An account of one driver that agents run on: its login is a file in the account's folder on the accounts volume,
 * mounted read-only into its agents' containers.
 *
 * @property string $id
 * @property DriverKey $driver
 * @property string $label
 * @property int $name_revision
 * @property SignInMethod $sign_in_method
 * @property string|null $credential_generation
 * @property-read string $login_folder
 * @property string|null $start_model
 * @property string|null $start_effort
 * @property bool $is_start_default
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 *
 * @mixin \Eloquent
 */
final class Account extends JournalModel implements EventSource
{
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

    /**
     * The account a terminal driver runs under on a host machine: it signs in there, so the journal keeps no login of
     * it, only this row its sessions name.
     */
    public static function createForTerminal(TerminalDriver $driver, string $hostMachineName): self
    {
        return self::findTerminal($driver, $hostMachineName)
            ?? self::create($driver->key(), $hostMachineName, SignInMethod::Terminal);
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

    // ----------[ Transformers ]----------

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

    // ----------[ Queries ]----------

    /**
     * The driver's default accounts: one, or none before the owner chose one.
     *
     * @return list<self>
     */
    public static function findDefaultsOf(DriverKey $driver): array
    {
        return array_values(self::query()->ofDriver($driver)->startDefault()->limit(10)->get()->all());
    }

    /**
     * Every account, by label.
     *
     * @return list<self>
     */
    public static function findListed(): array
    {
        return array_values(self::query()->byLabel()->get()->all());
    }

    /**
     * One page of the accounts, by label.
     *
     * @return LengthAwarePaginator<int, self>
     */
    public static function findListedPage(int $page, int $size): LengthAwarePaginator
    {
        return self::query()->byLabel()->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Whether the driver has an account, asked by the journal's own seeding, which acts for nobody.
     */
    public static function hasAnyOf(DriverKey $driver): bool
    {
        return self::query()->withoutGlobalScope(AccountOwnerScope::class)->ofDriver($driver)->exists();
    }

    /**
     * Whether any account exists to start an agent on.
     */
    public static function hasAny(): bool
    {
        return self::query()->exists();
    }

    /**
     * Whether the account is still kept, asked by the journal's own cleanup, which acts for nobody and so would see
     * no account through the owner's read scope.
     */
    public static function isKept(string $accountId): bool
    {
        return self::query()->withoutGlobalScope(AccountOwnerScope::class)->whereKey($accountId)->exists();
    }

    /**
     * The host machine's account of the terminal driver; none before its first terminal session.
     */
    public static function findTerminal(TerminalDriver $driver, string $hostMachineName): self|null
    {
        $accounts = self::query()->ofDriver($driver->key())->signedInBy(SignInMethod::Terminal);

        return $accounts->labelled($hostMachineName)->first();
    }

    // ----------[ Scopes ]----------

    /**
     * The accounts in the order of their labels.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byLabel(Builder $query): void
    {
        $query->orderBy('label');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofDriver(Builder $query, DriverKey $driver): void
    {
        $query->where('driver', $driver->key);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function signedInBy(Builder $query, SignInMethod $method): void
    {
        $query->where('sign_in_method', $method->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function labelled(Builder $query, string $label): void
    {
        $query->where('label', $label);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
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
}
