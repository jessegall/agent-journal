<?php

declare(strict_types=1);

namespace App\Models\Accounts;

use App\Contracts\Events\EventSource;
use App\Events\Accounts\AccountAdded;
use App\Events\Accounts\AccountRemoved;
use App\Events\Accounts\AccountRenamed;
use App\Models\Support\JournalModel;
use Carbon\CarbonImmutable;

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
final class Account extends JournalModel implements EventSource
{
    // ----------[ Constructors ]----------

    /**
     * A new account of the driver, under the label the owner gave it.
     */
    public static function add(string $driver, string $label): self
    {
        $account = new self();
        $account->driver = $driver;
        $account->label = $label;
        $account->saveAndAssert();
        $account->raise(new AccountAdded($account->id, $driver));

        return $account;
    }

    // ----------[ Mutations ]----------

    public function rename(string $label): void
    {
        $this->label = $label;
        $this->saveAndAssert();
        $this->raise(new AccountRenamed($this->id, $this->driver));
    }

    public function remove(): void
    {
        $this->delete();
        $this->raise(new AccountRemoved($this->id, $this->driver));
    }

    // ----------[ Reads ]----------

    /**
     * Every account, by label.
     *
     * @return list<self>
     */
    public static function findListed(): array
    {
        return self::query()->orderBy('label')->get()->all();
    }

    /**
     * Whether any account exists to start an agent on.
     */
    public static function hasAny(): bool
    {
        return self::query()->exists();
    }
}
