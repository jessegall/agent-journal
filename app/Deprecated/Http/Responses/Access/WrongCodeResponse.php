<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses\Access;

use App\Deprecated\Http\Layouts\Login\CodeChallengePageLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;

/**
 * Fortify's answer to a second code that did not work: back to the code step it came from, the app's or the backup
 * code's, with the refusal under its field.
 *
 * @deprecated
 */
final readonly class WrongCodeResponse implements FailedTwoFactorLoginResponse
{
    public function __construct(private Redirector $redirect) {}

    /**
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        $field = $request->filled('recovery_code') ? 'recovery_code' : 'code';

        return $this->redirect->back(303)->withErrors([$field => CodeChallengePageLayout::REFUSED_CODE]);
    }
}
