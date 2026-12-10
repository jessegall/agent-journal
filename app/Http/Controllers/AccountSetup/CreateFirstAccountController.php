<?php

declare(strict_types=1);

namespace App\Http\Controllers\AccountSetup;

use App\Access\Commands\CreateFirstAccount\CreateFirstAccountCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Http\Pages\Accounts\Setup\Resolvers\AccountDraftDataResolver;
use App\Http\Requests\Accounts\Setup\CreateFirstAccountRequest;
use App\Http\Responses\Access\FirstAccountCreatedResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Makes the first account from the name and email kept so far and the password sent, signs it in and offers two-step
 * sign-in. A browser that lost its name and email starts at the name step; one that lost the race for the account to
 * another browser is sent to sign in, with the note that the journal has its account.
 *
 * @deprecated
 */
final readonly class CreateFirstAccountController
{
    #[DispatchesCommand(CreateFirstAccountCommand::class)]
    public function __invoke(
        CreateFirstAccountRequest $request,
        AccountDraftDataResolver $drafts,
        JournalCommandDispatcher $commands,
        FirstAccountCreatedResponse $created,
    ): RedirectResponse {
        $draft = $drafts->resolve();
        $command = new CreateFirstAccountCommand($draft->name(), $draft->email, $request->password());
        $account = $commands->run(CreateFirstAccountCommand::WORK, $command)->get();

        return $created->signIn($account);
    }
}
