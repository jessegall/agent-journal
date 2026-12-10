<?php

declare(strict_types=1);

namespace App\Http\Controllers\AccountSetup;

use App\Http\Data\AccountDraftData;
use App\Http\Pages\Accounts\Setup\Resolvers\AccountDraftDataResolver;
use App\Http\Requests\Accounts\Setup\AccountEmailRequest;
use App\Http\Responses\PageActionResponder;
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
