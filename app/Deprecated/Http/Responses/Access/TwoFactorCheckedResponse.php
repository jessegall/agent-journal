<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses\Access;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\TwoFactorConfirmedResponse;

/**
 * Fortify's answer once the app's first code proved two-step sign-in works: the backup codes, to save.
 *
 * @deprecated
 */
final readonly class TwoFactorCheckedResponse implements TwoFactorConfirmedResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        return new RedirectResponse(route('account-setup.backup-codes'), 303);
    }
}
