<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Drivers\Accounts\Models\AccountLogin;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * A request about one provider login, such as the code pasted back to it.
 */
#[Scoped]
class AccountLoginRequest extends AccountRequest
{
    /**
     * The login the address names, read once for the visit; not found when it does not exist.
     */
    #[Override]
    public function record(): AccountLogin
    {
        return once(fn (): AccountLogin => AccountLogin::query()->findOrFail($this->recordId()));
    }

    /**
     * The route value that holds the login's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'login';
    }
}
