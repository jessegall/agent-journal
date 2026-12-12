<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Requests;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Requests\RecordRequest;

final class AccountRequest extends RecordRequest
{
    /**
     * The account the address names; not found when it does not exist.
     */
    public function record(): Account
    {
        return Account::query()->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the account's id.
     */
    protected function routeParameter(): string
    {
        return 'account';
    }
}
