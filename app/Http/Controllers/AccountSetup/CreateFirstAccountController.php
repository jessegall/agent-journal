<?php

declare(strict_types=1);

namespace App\Http\Controllers\AccountSetup;

use App\Access\Commands\CreateFirstAccount\CreateFirstAccountCommand;
use App\Access\Exceptions\FirstAccountRefused;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Http\Data\AccountDraftData;
use App\Http\Pages\AccountSetup\Resolvers\AccountDraftDataResolver;
use App\Http\Requests\AccountSetup\CreateFirstAccountRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\RedirectResponse;

/**
 * Makes the first account from the name and email kept so far and the password sent, signs it in and offers two-step
 * sign-in. A browser that lost its name and email starts at the name step; one that lost the race for the account to
 * another browser is sent to sign in, with the note that the journal has its account.
 */
final readonly class CreateFirstAccountController
{
    #[DispatchesCommand(CreateFirstAccountCommand::class)]
    public function __invoke(
        CreateFirstAccountRequest $request,
        AccountDraftDataResolver $drafts,
        JournalCommandDispatcher $commands,
        StatefulGuard $guard,
        Session $session,
        PageActionResponder $responses,
    ): RedirectResponse {
        $draft = $drafts->resolve();

        if (! $draft->isComplete()) {
            return $responses->to(route('account-setup.name'));
        }

        $command = new CreateFirstAccountCommand($draft->name(), $draft->email, $request->password());

        try {
            $accountId = $commands->run(CreateFirstAccountCommand::WORK, $command)->get();
        } catch (FirstAccountRefused) {
            $note = FirstAccountRefused::SIGN_IN_NOTE;

            return $responses->onToWith(route('login'), FirstAccountRefused::NOTE_FLASH_KEY, $note);
        }

        $guard->loginUsingId($accountId);
        $session->regenerate();
        $session->forget(AccountDraftData::SESSION_KEY);

        return $responses->to(route('account-setup.two-step'));
    }
}
