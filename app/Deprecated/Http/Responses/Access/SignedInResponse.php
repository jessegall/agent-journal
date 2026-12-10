<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses\Access;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;

/**
 * Fortify's answer to a sign-in, with a password or with its second code: the Opening your journal page, which opens
 * the page the user first asked for, kept for it here.
 *
 * @deprecated
 */
final readonly class SignedInResponse implements LoginResponse, TwoFactorLoginResponse
{
    /**
     * The flash key the opening page reads the address from.
     */
    public const string ADDRESS_FLASH_KEY = 'openingAddress';

    /**
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        $session = $request->session();
        $session->flash(self::ADDRESS_FLASH_KEY, $session->pull('url.intended', route('home')));

        return new RedirectResponse(route('login.opening'), 303);
    }
}
