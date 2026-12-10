<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses\Access;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\TwoFactorEnabledResponse;

/**
 * Fortify's answer once Turn it on made the key of two-step sign-in: the code to scan with the phone.
 *
 * @deprecated
 */
final readonly class TwoFactorTurnedOnResponse implements TwoFactorEnabledResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        return new RedirectResponse(route('account-setup.scan'), 303);
    }
}
