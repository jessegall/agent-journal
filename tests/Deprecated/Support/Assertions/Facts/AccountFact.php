<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Assertions\Facts;

use App\Deprecated\Accounts\Models\Account;
use Tests\Deprecated\Support\Assertions\Contracts\FactScope;

/**
 * A driver account the journal saved: its driver and its status.
 */
final readonly class AccountFact implements FactScope
{
    public function __construct(private Account $account) {}

    public function facts(): array
    {
        return [
            'driver' => $this->account->account_protocol,
            'status' => $this->account->status,
        ];
    }
}
