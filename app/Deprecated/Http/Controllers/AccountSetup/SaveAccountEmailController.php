<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\AccountSetup;

use App\Deprecated\Http\Data\AccountDraftData;
use App\Deprecated\Http\Pages\Accounts\Setup\Resolvers\AccountDraftDataResolver;
use App\Deprecated\Http\Requests\Accounts\Setup\AccountEmailRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\RedirectResponse;

/**
 * Keeps the email the user gave until the account is made, then shows the password step.
 *
 * @deprecated
 */
final readonly class SaveAccountEmailController
{
    public function __invoke(
        AccountEmailRequest $request,
        AccountDraftDataResolver $drafts,
        Session $session,
        PageActionResponder $responses,
    ): RedirectResponse {
        $draft = $drafts->resolve()->withEmail($request->email());
        $session->put(AccountDraftData::SESSION_KEY, $draft->toArray());

        return $responses->to(route('account-setup.password'));
    }
}
