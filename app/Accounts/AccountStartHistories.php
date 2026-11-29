<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Support\RecordIdentity;
use App\Values\AccountUse;

final readonly class AccountStartHistories
{
    /** @var array<string, list<AccountUse>> */
    private array $byAccount;

    /** @param list<AccountUse> $starts */
    public function __construct(array $starts)
    {
        $byAccount = [];

        foreach ($starts as $use) {
            $byAccount[$use->account->reference()][] = $use;
        }

        $this->byAccount = $byAccount;
    }

    /** @return list<AccountUse> */
    public function forAccount(RecordIdentity $account): array
    {
        return $this->byAccount[$account->reference()] ?? [];
    }
}
