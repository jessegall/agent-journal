<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Requests;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Http\Requests\RecordRequest;
use Illuminate\Container\Attributes\Scoped;
use Override;

#[Scoped]
final class AccountRequest extends RecordRequest
{
    /**
     * The account the address names, read once for the visit; not found when it does not exist or is
     * not for the user.
     */
    #[Override]
    public function record(): Account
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
