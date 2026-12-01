<?php

declare(strict_types=1);

namespace App\Accounts\Data;

use App\Drivers\Contracts\AgentDriver;
use App\Models\Accounts\Account;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One account as the pages list it: its name, and its driver by key and name.
 */
#[TypeScript]
final class AccountItemData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $driver,
        public readonly string $driverLabel,
    ) {}

    public static function fromAccount(Account $account, AgentDriver $driver): self
    {
        return new self($account->id, $account->label, $driver->key(), $driver->label());
    }
}
