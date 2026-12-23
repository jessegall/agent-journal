<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use Illuminate\Container\Attributes\Scoped;
use Override;

#[Scoped]
class AccountRequest extends RecordRequest
{
    /**
     * The account the address names, read once for the visit; not found when it does not exist or is
     * not for the user.
     */
    #[Override]
    public function record(): Account|AccountLogin
    {
        return once(fn (): Account => Account::query()
            ->allowedFor((string) $this->user()?->getAuthIdentifier())
            ->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the account's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'account';
    }
}
