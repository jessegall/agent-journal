<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Responses\Access;

use App\Deprecated\Http\Data\AccountDraftData;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\RedirectResponse;

/**
 * Setup's answer once the first account is made: the owner is signed in on a fresh session without the draft, and
 * goes on to the two-step sign-in step.
 *
 * @deprecated
 */
final readonly class FirstAccountCreatedResponse
{
    public function __construct(
        private StatefulGuard $guard,
        private Session $session,
        private PageActionResponder $responses,
    ) {}

    public function signIn(RecordIdentity $account): RedirectResponse
    {
        $this->guard->loginUsingId($account->id);
        $this->session->regenerate();
        $this->session->forget(AccountDraftData::SESSION_KEY);

        return $this->responses->to(route('account-setup.two-step'));
    }
}
