<?php

declare(strict_types=1);

namespace App\Models\Accounts;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Contracts\Events\EventSource;
use App\Events\Accounts\AccountAdded;
use App\Events\Accounts\AccountRemoved;
use App\Events\Accounts\AccountRenamed;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * An account of one driver that agents run on: its login is a file in the account's folder on the accounts volume,
 * mounted read-only into its agents' containers.
 *
 * @property string $id
 * @property string $driver
 * @property string $label
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 *
 * @mixin \Eloquent
 */
final class Account extends JournalModel implements EventSource, ReadableModel
{
    use BoundedReads;
    use Linkable;

    // ----------[ Constructors ]----------

    /**
     * A new account of the driver, under the label the owner gave it.
     */
    public static function create(string $driver, string $label): self
    {
        $account = new self();
        $account->driver = $driver;
        $account->label = $label;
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
        $this->saveAndAssert();
        $this->raise(new AccountRenamed($this->id, $this->driver));
    }

    /**
     * The owner removes the account; its login file goes with it.
     */
    public function remove(): void
    {
        $this->delete();
        $this->raise(new AccountRemoved($this->id, $this->driver));
    }

    // ----------[ Queries ]----------

    /**
     * Every account, by label.
     *
     * @return list<self>
     */
    public static function findListed(): array
    {
        return self::query()->byLabel()->get()->all();
    }

    /**
     * Whether any account exists to start an agent on.
     */
    public static function hasAny(): bool
    {
        return self::query()->exists();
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
}
